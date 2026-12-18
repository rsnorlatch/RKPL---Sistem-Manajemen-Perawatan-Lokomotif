// load.js — k6 untuk Sistem Manajemen Perawatan Lokomotif (PHP Native)
// Dipakai untuk LK-1 (kinerja), LK-4 (soak/keandalan), LK-5 (skalabilitas).
//
// CONTOH PEMAKAIAN (jalankan di komputer uji, bukan produksi):
//   LK-1  : k6 run -e MODE=load -e VUS=20  load.js
//           k6 run -e MODE=load -e VUS=50  load.js     (lalu 100)
//   LK-4  : k6 run -e MODE=soak -e VUS=15 -e DURATION=15m load.js
//   LK-5  : k6 run -e MODE=step load.js                (10→25→50→100→200, tiap tahap 2 menit)
//
// Variabel lingkungan (semua opsional):
//   BASE_URL  alamat aplikasi, default http://localhost:8000
//   APP_USER / APP_PASS  akun uji (default: akun maintainer dari lms.sql)
//   LIST_PATH halaman "daftar data", default /front-end/jadwal.php
//   WRITE     1 = ikut uji simpan data (default), 0 = hanya baca
//   P95_MS    batas p95 yang dipakai sebagai target (default 800)

import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter } from 'k6/metrics';

const BASE = __ENV.BASE_URL || 'http://localhost:8000';
const USER = __ENV.APP_USER || 'Masinis3';
const PASS = __ENV.APP_PASS || 'masinis3';
const MODE = __ENV.MODE || 'load';
const VUS = parseInt(__ENV.VUS || '20', 10);
const DURATION = __ENV.DURATION || '15m';
const LIST_PATH = __ENV.LIST_PATH || '/front-end/jadwal.php';
const WRITE = (__ENV.WRITE || '1') === '1';
const P95 = parseInt(__ENV.P95_MS || '800', 10);

const LOGIN_URL = `${BASE}/src/feature/login/endpoint/login.php`;
const SAVE_URL = `${BASE}/src/feature/maintenance_schedule/endpoint/add_schedule.php`;

// Penanda tambahan di luar http_req_failed (PHP bisa membalas 200 berisi pesan error)
const appErrors = new Counter('app_errors');
const scheduleConflicts = new Counter('schedule_conflicts');
const scheduleSaved = new Counter('schedule_saved');

function buildScenario() {
  if (MODE === 'step') {
    const stages = [];
    for (const target of [10, 25, 50, 100, 200]) {
      stages.push({ duration: '30s', target });  // naik
      stages.push({ duration: '2m', target });   // tahan 2 menit (sesuai LK-5)
    }
    stages.push({ duration: '30s', target: 0 });
    return { executor: 'ramping-vus', startVUs: 0, stages, gracefulRampDown: '30s' };
  }
  if (MODE === 'soak') {
    return { executor: 'constant-vus', vus: VUS, duration: DURATION };
  }
  // MODE=load : naik 0 → VUS, tahan, turun
  return {
    executor: 'ramping-vus',
    startVUs: 0,
    stages: [
      { duration: '1m', target: VUS },
      { duration: '3m', target: VUS },
      { duration: '30s', target: 0 },
    ],
    gracefulRampDown: '30s',
  };
}

export const options = {
  scenarios: { main: buildScenario() },
  // Target ditetapkan SEBELUM menguji (aturan LK). Ubah P95_MS bila target Anda berbeda.
  thresholds: {
    http_req_failed: ['rate<0.01'],
    'http_req_duration{page:login}': [`p(95)<${P95}`],
    'http_req_duration{page:daftar}': [`p(95)<${P95}`],
    'http_req_duration{page:simpan}': [`p(95)<${P95}`],
    app_errors: ['count==0'],
  },
  summaryTrendStats: ['avg', 'med', 'p(90)', 'p(95)', 'max'],
};

function hasPhpError(body) {
  return typeof body === 'string' &&
    /(Fatal error|Uncaught|Warning:|mysqli_sql_exception|Stack trace)/.test(body);
}

// Tanggal acak jauh di masa depan agar tidak bentrok dengan jadwal bawaan (cek overlap aplikasi)
function randomDay() {
  const days = Math.floor(Math.random() * 2000000);          // ±5.400 tahun, masih < tahun 9999
  const d = new Date(Date.UTC(2100, 0, 1) + days * 86400000);
  return d.toISOString().slice(0, 10);
}

export default function () {
  // 1) LOGIN — redirect tidak diikuti agar yang terukur hanya POST login itu sendiri
  const login = http.post(
    LOGIN_URL,
    { username: USER, password: PASS },
    { redirects: 0, tags: { page: 'login' } }
  );
  const loc = login.headers['Location'] || '';
  if (__VU === 1 && __ITER === 0) {
    console.log(`LOGIN status=${login.status}`);
    console.log(`LOGIN Location=${loc}`);
  }
  const loginOk = check(login, {
    'login: 302': (r) => r.status === 302,
    'login: menuju dashboard': () => loc.includes('dashboard_'),
  });
  if (!loginOk) {
    appErrors.add(1);
    sleep(1);
    return;
  }

  // Dashboard sesuai peran (diambil dari header Location)
  const dashboard = loc.split('/').pop();
  const dash = http.get(`${BASE}/front-end/${dashboard}`, { tags: { page: 'dashboard' } });
  if (!check(dash, { 'dashboard: 200': (r) => r.status === 200 }) || hasPhpError(dash.body)) {
    appErrors.add(1);
  }
  sleep(1);

  // 2) DAFTAR DATA
  const list = http.get(`${BASE}${LIST_PATH}`, { tags: { page: 'daftar' } });
  if (!check(list, { 'daftar: 200': (r) => r.status === 200 }) || hasPhpError(list.body)) {
    appErrors.add(1);
  }
  sleep(1);

  // 3) SIMPAN DATA (tambah jadwal perawatan untuk lokomotif id=1)
  if (WRITE) {
    const day = randomDay();
    const save = http.post(
      SAVE_URL,
      {
        locomotive_id: '1',
        start: `${day} 00:00:00`,
        end: `${day} 23:59:59`,
      },
      { redirects: 0, tags: { page: 'simpan' } }
    );
    const to = save.headers['Location'] || '';
    if (save.status === 302 && to.includes('status=success')) {
      scheduleSaved.add(1);
    } else if (save.status === 302 && to.includes('schedule_unavailable')) {
      scheduleConflicts.add(1);          // bentrok tanggal: bukan error aplikasi
    } else {
      appErrors.add(1);                  // 5xx / respons tak terduga
    }
    sleep(1);
  }
}
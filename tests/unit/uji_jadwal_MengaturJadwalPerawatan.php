<?php
require __DIR__ . "/../../vendor/autoload.php";

use lms\feature\locomotive_management\entities\Locomotive;
use lms\feature\locomotive_management\persistence\InMemoryLocomotiveRepository;
use lms\feature\maintenance_schedule\entities\Schedule;
use lms\feature\maintenance_schedule\persistence\InMemoryScheduleRepository;
use lms\feature\maintenance_schedule\Scheduler;

/*
 * Pengujian EP + BVA rentang tanggal jadwal perawatan (FR-015), method add_schedule().
 * Data awal: lokomotif 1 dan 2 terdaftar; lokomotif 1 sudah punya jadwal 10-15 Mei 2026.
 * Expected:
 *  - Success                : hasil Success dan jumlah jadwal bertambah 1 (jadwal tersimpan)
 *  - selain Success (ditolak): hasil sesuai enum dan jumlah jadwal TIDAK berubah (tidak tersimpan)
 */
function buat_scheduler(): array
{
    $loko = new InMemoryLocomotiveRepository([
        new Locomotive(1, 1, "CC201"),
        new Locomotive(2, 1, "CC203"),
    ]);
    $jadwal = new InMemoryScheduleRepository([
        new Schedule(1, new DateTime("2026-05-10 00:00:00"), new DateTime("2026-05-15 23:59:59"), 1),
    ]);
    return [new Scheduler($loko, $jadwal), $jadwal];
}

// [ID TC, teknik, id lokomotif, mulai, selesai, expected]
$kasus = [
    ["TC-018", "EP P1",  1,  "2026-05-01", "2026-05-05", "Success"],
    ["TC-019", "EP P2",  1,  "2026-05-20", "2026-05-25", "Success"],
    ["TC-020", "EP P3",  1,  "2026-05-12", "2026-05-18", "ScheduleUnavailable"],
    ["TC-021", "EP P4",  1,  "2026-05-05", "2026-05-12", "ScheduleUnavailable"],
    ["TC-022", "EP P5",  1,  "2026-05-05", "2026-05-20", "ScheduleUnavailable"],
    ["TC-023", "EP P6",  1,  "2026-05-12", "2026-05-13", "ScheduleUnavailable"],
    ["TC-024", "EP P7",  2,  "2026-05-10", "2026-05-15", "Success"],
    ["TC-025", "EP P8",  99, "2026-05-01", "2026-05-05", "LocomotiveNotFound"],
    ["TC-026", "BVA",    1,  "2026-05-09", "2026-05-09", "Success"],
    ["TC-027", "BVA",    1,  "2026-05-10", "2026-05-10", "ScheduleUnavailable"],
    ["TC-028", "BVA",    1,  "2026-05-11", "2026-05-11", "ScheduleUnavailable"],
    ["TC-029", "BVA",    1,  "2026-05-14", "2026-05-14", "ScheduleUnavailable"],
    ["TC-030", "BVA",    1,  "2026-05-15", "2026-05-15", "ScheduleUnavailable"],
    ["TC-031", "BVA",    1,  "2026-05-16", "2026-05-16", "Success"],
    ["TC-032", "EP P9",  1,  "2026-05-20", "2026-05-22", "Success"],
    ["TC-033", "EP P10", 1,  "2026-05-22", "2026-05-20", "InvalidRange"],
    ["TC-034", "BVA",    1,  "2026-05-20", "2026-05-20", "Success"],
];

echo str_pad("ID TC", 8) . str_pad("Teknik", 8) . str_pad("Loko", 6) . str_pad("Mulai", 12)
   . str_pad("Selesai", 12) . str_pad("Expected", 22) . str_pad("Actual", 22)
   . str_pad("Jadwal", 9) . "Status\n";
echo str_repeat("-", 105) . "\n";

$gagal = 0;
foreach ($kasus as [$id, $teknik, $loko, $mulai, $selesai, $expected]) {
    [$scheduler, $repo] = buat_scheduler();
    $sebelum = $repo->count();

    try {
        $hasil = $scheduler->add_schedule(
            $loko,
            new DateTime("$mulai 00:00:00"),
            new DateTime("$selesai 23:59:59")
        );
        $actual  = $hasil->name;
        $sesudah = $repo->count();
        $tambah  = ($expected === "Success") ? 1 : 0;
        $lulus   = ($actual === $expected) && ($sesudah - $sebelum === $tambah);
        $info    = "$sebelum->$sesudah";
    } catch (Throwable $e) {
        $actual = get_class($e);
        $info   = "-";
        $lulus  = false;
    }

    if (!$lulus) {
        $gagal++;
    }

    echo str_pad($id, 8) . str_pad($teknik, 8) . str_pad((string)$loko, 6) . str_pad($mulai, 12)
       . str_pad($selesai, 12) . str_pad($expected, 22) . str_pad($actual, 22)
       . str_pad($info, 9) . ($lulus ? "Pass" : "FAIL") . "\n";
}

echo str_repeat("-", 105) . "\n";
echo "Total: " . count($kasus) . " | Pass: " . (count($kasus) - $gagal) . " | Fail: $gagal\n";
exit($gagal > 0 ? 1 : 0);
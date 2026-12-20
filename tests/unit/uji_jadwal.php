<?php
require __DIR__ . "/../../vendor/autoload.php";

use lms\feature\maintenance_schedule\Scheduler;

// Data awal: lokomotif 1 dan 2 terdaftar; lokomotif 1 sudah punya jadwal 10-15 Mei 2026
function buat_scheduler(): Scheduler
{
    return Scheduler::create_inmemory()
        ->with_locomotive(1, 1, "CC201")
        ->with_locomotive(2, 1, "CC203")
        ->with_schedule(1, new DateTime("2026-05-10 00:00:00"), new DateTime("2026-05-15 23:59:59"), 1)
        ->build();
}

// [ID TC, id lokomotif, mulai, selesai, expected]
$kasus = [
    ["TC-018", 1,  "2026-05-01", "2026-05-05", "Success"],
    ["TC-019", 1,  "2026-05-20", "2026-05-25", "Success"],
    ["TC-020", 1,  "2026-05-12", "2026-05-18", "ScheduleUnavailable"],
    ["TC-021", 1,  "2026-05-05", "2026-05-12", "ScheduleUnavailable"],
    ["TC-022", 1,  "2026-05-05", "2026-05-20", "ScheduleUnavailable"],
    ["TC-023", 1,  "2026-05-12", "2026-05-13", "ScheduleUnavailable"],
    ["TC-024", 2,  "2026-05-10", "2026-05-15", "Success"],
    ["TC-025", 99, "2026-05-01", "2026-05-05", "LocomotiveNotFound"],
    ["TC-026", 1,  "2026-05-09", "2026-05-09", "Success"],
    ["TC-027", 1,  "2026-05-10", "2026-05-10", "ScheduleUnavailable"],
    ["TC-028", 1,  "2026-05-11", "2026-05-11", "ScheduleUnavailable"],
    ["TC-029", 1,  "2026-05-14", "2026-05-14", "ScheduleUnavailable"],
    ["TC-030", 1,  "2026-05-15", "2026-05-15", "ScheduleUnavailable"],
    ["TC-031", 1,  "2026-05-16", "2026-05-16", "Success"],
    ["TC-032", 1,  "2026-05-20", "2026-05-22", "Success"],
    ["TC-033", 1,  "2026-05-22", "2026-05-20", "Ditolak"],
    ["TC-034", 1,  "2026-05-20", "2026-05-20", "Success"],
];

echo str_pad("ID TC", 8) . str_pad("Loko", 6) . str_pad("Mulai", 12) . str_pad("Selesai", 12)
   . str_pad("Expected", 22) . str_pad("Actual", 22) . "Status\n";
echo str_repeat("-", 90) . "\n";

foreach ($kasus as [$id, $loko, $mulai, $selesai, $expected]) {
    try {
        $hasil = buat_scheduler()->add_schedule(
            $loko,
            new DateTime("$mulai 00:00:00"),
            new DateTime("$selesai 23:59:59")
        );
        $actual = $hasil->name;
        $lulus = ($expected === "Ditolak") ? ($actual !== "Success") : ($actual === $expected);
    } catch (Throwable $e) {
        $actual = get_class($e);
        $lulus = false;
    }

    echo str_pad($id, 8) . str_pad((string)$loko, 6) . str_pad($mulai, 12) . str_pad($selesai, 12)
       . str_pad($expected, 22) . str_pad($actual, 22) . ($lulus ? "Pass" : "FAIL") . "\n";
}
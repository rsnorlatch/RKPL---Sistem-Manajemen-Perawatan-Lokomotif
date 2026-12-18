<?php
require __DIR__ . "/../../vendor/autoload.php";

use lms\feature\maintenance_schedule\Scheduler;

// Data awal normal: loko 1 dan 2 terdaftar; loko 1 punya jadwal 10-15 Mei 2026
function data_normal(): Scheduler
{
    return Scheduler::create_inmemory()
        ->with_locomotive(1, 1, "CC201")
        ->with_locomotive(2, 1, "CC203")
        ->with_schedule(1, new DateTime("2026-05-10 00:00:00"), new DateTime("2026-05-15 23:59:59"), 1)
        ->build();
}

// Data khusus Rule 4: loko 99 TIDAK terdaftar, tetapi sudah punya jadwal 10-15 Mei (data tidak konsisten)
function data_rule4(): Scheduler
{
    return Scheduler::create_inmemory()
        ->with_schedule(1, new DateTime("2026-05-10 00:00:00"), new DateTime("2026-05-15 23:59:59"), 99)
        ->build();
}

// [ID TC, rule, scheduler, id loko, mulai, selesai, expected]
$kasus = [
    ["TC-035", "Rule 1", data_normal(), 1,  "2026-06-01", "2026-06-02", "Success"],
    ["TC-036", "Rule 2", data_normal(), 1,  "2026-05-12", "2026-05-13", "ScheduleUnavailable"],
    ["TC-037", "Rule 3", data_normal(), 99, "2026-06-01", "2026-06-02", "LocomotiveNotFound"],
    ["TC-038", "Rule 4", data_rule4(),  99, "2026-05-12", "2026-05-13", "Ditolak"],
];

echo str_pad("ID TC", 8) . str_pad("Rule", 8) . str_pad("Loko", 6) . str_pad("Mulai", 12) . str_pad("Selesai", 12)
   . str_pad("Expected", 22) . str_pad("Actual", 22) . "Status\n";
echo str_repeat("-", 96) . "\n";

foreach ($kasus as [$id, $rule, $scheduler, $loko, $mulai, $selesai, $expected]) {
    $hasil = $scheduler->add_schedule($loko, new DateTime("$mulai 00:00:00"), new DateTime("$selesai 23:59:59"));
    $actual = $hasil->name;
    $lulus = ($expected === "Ditolak") ? ($actual !== "Success") : ($actual === $expected);

    echo str_pad($id, 8) . str_pad($rule, 8) . str_pad((string)$loko, 6) . str_pad($mulai, 12) . str_pad($selesai, 12)
       . str_pad($expected, 22) . str_pad($actual, 22) . ($lulus ? "Pass" : "FAIL") . "\n";
}
<?php
require __DIR__ . "/../../vendor/autoload.php";

use lms\feature\maintenance_program\MaintenanceProgramEditor;

// [ID TC, data uji, valid?]  (valid = harus tersimpan; invalid = harus ditolak, nomor urut tetap 3)
$kasus = [
    ["TC-001", 2,     true],
    ["TC-002", 5,     false],
    ["TC-003", -3,    false],
    ["TC-004", "abc", false],
    ["TC-005", 2.5,   false],
    ["TC-006", 0,     false],
    ["TC-007", 1,     true],
    ["TC-008", 2,     true],
    ["TC-009", 3,     true],
    ["TC-010", 4,     false],
];

echo str_pad("ID TC", 8) . str_pad("Data uji", 10) . str_pad("Expected", 12) . str_pad("Actual", 40) . "Status\n";
echo str_repeat("-", 80) . "\n";

foreach ($kasus as [$id, $data, $valid]) {
    // data awal: 3 unit dengan nomor urut 1, 2, 3
    $editor = MaintenanceProgramEditor::create_inmemory()
        ->with_unit(1, 1, "Evaluasi A", "dA", "Preventif")
        ->with_unit(2, 2, "Evaluasi B", "dB", "Korektif")
        ->with_unit(3, 3, "Evaluasi C", "dC", "Preventif")
        ->build();

    try {
        $hasil = $editor->edit_unit(3, $data, "Evaluasi C", "dC", "Preventif");
        $urut = $editor->_units->get(3)->sequence_number;
        $actual = $hasil->name . ", nomor urut = " . $urut;
        $lulus = $valid ? ($urut === $data) : ($urut === 3);
    } catch (Throwable $e) {
        $actual = get_class($e) . " (tidak ditangani)";
        $lulus = false;
    }

    echo str_pad($id, 8)
        . str_pad(var_export($data, true), 10)
        . str_pad($valid ? "Diterima" : "Ditolak", 12)
        . str_pad($actual, 40)
        . ($lulus ? "Pass" : "FAIL") . "\n";
}
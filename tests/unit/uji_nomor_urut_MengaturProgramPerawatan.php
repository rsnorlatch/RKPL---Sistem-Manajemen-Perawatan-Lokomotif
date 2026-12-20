<?php
require __DIR__ . "/../../vendor/autoload.php";

use lms\feature\maintenance_program\MaintenanceProgramEditor;
use lms\feature\maintenance_program\MaintenanceProgramEditorResult as R;

// Enum MaintenanceProgramEditorResult didefinisikan di file MaintenanceProgramEditor.php,
// sehingga kelas editor harus dimuat (autoload) lebih dulu sebelum enum dipakai.
class_exists(MaintenanceProgramEditor::class);

/*
 * Pengujian EP + BVA nomor urut unit perawatan (FR-016), method edit_unit().
 * Data awal: 3 unit dengan nomor urut 1, 2, 3. Unit yang diedit: id 3 (urut awal 3).
 * Kolom: [ID TC, teknik, data uji, hasil yang diharapkan]
 *  - Success         : nomor urut unit id 3 berubah menjadi nilai uji
 *  - InvalidSequence : ditolak, nomor urut unit id 3 tetap 3
 */
$kasus = [
    ["TC-001", "EP valid",       2,     R::Success],
    ["TC-002", "EP invalid",     5,     R::InvalidSequence],
    ["TC-003", "EP invalid",     -3,    R::InvalidSequence],
    ["TC-004", "EP invalid",     "abc", R::InvalidSequence],
    ["TC-005", "BVA di bawah",   2.5,   R::InvalidSequence],
    ["TC-006", "BVA di bawah",   0,     R::InvalidSequence],
    ["TC-007", "BVA bawah",      1,     R::Success],
    ["TC-008", "BVA di atas bw", 2,     R::Success],
    ["TC-009", "BVA atas",       3,     R::Success],
    ["TC-010", "BVA di atas",    4,     R::InvalidSequence],
];

function bangun_editor()
{
    return MaintenanceProgramEditor::create_inmemory()
        ->with_unit(1, 1, "Evaluasi A", "dA", "Preventif")
        ->with_unit(2, 2, "Evaluasi B", "dB", "Korektif")
        ->with_unit(3, 3, "Evaluasi C", "dC", "Preventif")
        ->build();
}

echo str_pad("ID TC", 8) . str_pad("Teknik", 16) . str_pad("Data uji", 9)
    . str_pad("Expected", 17) . str_pad("Actual", 34) . "Status\n";
echo str_repeat("-", 90) . "\n";

$gagal = 0;
foreach ($kasus as [$id, $teknik, $data, $expected]) {
    $editor = bangun_editor();

    try {
        $hasil = $editor->edit_unit(3, $data, "Evaluasi C", "dC", "Preventif");
        $urut  = $editor->_units->get(3)->sequence_number;

        // Success: urut harus = data uji. Ditolak: hasil harus InvalidSequence DAN urut tetap 3.
        $urut_benar = ($expected === R::Success) ? ($urut === $data) : ($urut === 3);
        $lulus  = ($hasil === $expected) && $urut_benar;
        $actual = $hasil->name . ", nomor urut = " . $urut;
    } catch (Throwable $e) {
        $lulus  = false;
        $actual = get_class($e) . " (tidak ditangani)";
    }

    if (!$lulus) {
        $gagal++;
    }

    echo str_pad($id, 8) . str_pad($teknik, 16) . str_pad(var_export($data, true), 9)
        . str_pad($expected->name, 17) . str_pad($actual, 34)
        . ($lulus ? "Pass" : "FAIL") . "\n";
}

echo str_repeat("-", 90) . "\n";
echo "Total: " . count($kasus) . " | Pass: " . (count($kasus) - $gagal) . " | Fail: $gagal\n";
exit($gagal > 0 ? 1 : 0);
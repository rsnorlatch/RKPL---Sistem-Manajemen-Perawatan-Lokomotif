<?php

namespace lms\feature\maintenance_program\endpoint;

use lms\feature\maintenance_program\MaintenanceProgramEditor;
use lms\feature\maintenance_program\MaintenanceProgramEditorResult;
use lms\feature\maintenance_program\persistence\MySqlMaintenanceUnitRepository;

require_once __DIR__ . "../../../../../vendor/autoload.php";
require_once __DIR__ . "../../../../db/lms.php";

$id = $_POST['id'];
$sequence_number = $_POST['sequence_number'];
$unit = $_POST['unit'];
$description = $_POST['description'] ?? null;
$unit_type = $_POST['unit_type'] ?? null;


$maintenance_unit = new MySqlMaintenanceUnitRepository($db);
$editor = new MaintenanceProgramEditor($maintenance_unit);

$current_unit = $maintenance_unit->get($id);

if ($current_unit === null) {
    echo "Failed to edit maintenance unit. Unit not found.";
    exit;
}

$result = $editor->edit_unit((int)$id, $current_unit->sequence_number, $unit, $description ?? $current_unit->description, $unit_type ?? $current_unit->unit_type);  // DEF-09: deskripsi dan jenis dari form

switch ($result) {
    case MaintenanceProgramEditorResult::Success:
        header("Location: ../../../../front-end/atur_program.php?status=$id");
        break;
    case MaintenanceProgramEditorResult::InvalidName:
        echo "Failed to edit maintenance unit. Unit name is required.";
        break;
    case MaintenanceProgramEditorResult::UnitNotFound:
        echo "Failed to edit maintenance unit. Unit not found.";
        break;
}
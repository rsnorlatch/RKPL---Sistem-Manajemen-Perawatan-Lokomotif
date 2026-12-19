<?php

namespace lms\feature\maintenance_program;

use lms\feature\maintenance_program\entities\IMaintenanceUnitRepository;
use lms\feature\maintenance_program\persistence\MySqlMaintenanceUnitRepository;
use lms\feature\maintenance_schedule\InMemorySchedulerBuilder;
use mysqli;

enum MaintenanceProgramEditorResult
{
    case Success;
    case UnitNotFound;
    case InvalidSequence;
    case InvalidName;
}

class MaintenanceProgramEditor
{
    public IMaintenanceUnitRepository $_units;

    function __construct(IMaintenanceUnitRepository $repository)
    {
        $this->_units = $repository;
    }

    public static function create_inmemory()
    {
        return new InMemoryMaintenanceProgramEditorBuilder();
    }

    public static function create_mysql(mysqli $db)
    {
        return new MaintenanceProgramEditor(new MySqlMaintenanceUnitRepository($db));
    }

    /** Rapikan nomor urut menjadi 1..N sesuai urutan nomor urut yang ada (tidak menimpa hasil penukaran). */
    private function normalize()
    {
        $units = $this->_units->getAll();
        usort($units, fn($a, $b) => [$a->sequence_number, $a->id] <=> [$b->sequence_number, $b->id]);
        foreach ($units as $index => $unit) {
            $this->_units->update($unit->id, $index + 1, $unit->unit_name, $unit->description, $unit->unit_type);
        }
    }

    public function add_unit(string $unit_name, string $description, string $unit_type)
    {
        if (trim($unit_name) === '') {                       // DEF-03
            return MaintenanceProgramEditorResult::InvalidName;
        }

        $units = $this->_units->getAll();
        $id = 1;                                             // DEF-05: id = id terbesar + 1
        $max_sequence = 0;
        foreach ($units as $u) {
            $id = max($id, $u->id + 1);
            $max_sequence = max($max_sequence, $u->sequence_number);
        }

        $this->_units->insert($id, $max_sequence + 1, $unit_name, $description, $unit_type);  // DEF-04: ditaruh paling akhir
        $this->normalize();

        return MaintenanceProgramEditorResult::Success;
    }

    public function edit_unit(int $id, mixed $sequence_number, string $unit_name, string $description, string $unit_type)
    {
        if ($this->_units->get($id) === null) {
            return MaintenanceProgramEditorResult::UnitNotFound;
        }

        if (trim($unit_name) === '') {                       // DEF-03
            return MaintenanceProgramEditorResult::InvalidName;
        }

        // DEF-01 dan DEF-02: nomor urut harus bilangan bulat 1..N
        $sequence = filter_var($sequence_number, FILTER_VALIDATE_INT);
        if ($sequence === false || $sequence < 1 || $sequence > $this->_units->count()) {
            return MaintenanceProgramEditorResult::InvalidSequence;
        }

        $this->_units->update($id, $sequence, $unit_name, $description, $unit_type);

        return MaintenanceProgramEditorResult::Success;
    }

    public function delete_unit(int $id)
    {
        if ($this->_units->get($id) === null) {
            return MaintenanceProgramEditorResult::UnitNotFound;
        }

        $this->_units->delete($id);
        $this->normalize();
        return MaintenanceProgramEditorResult::Success;
    }
}
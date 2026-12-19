<?php

namespace lms\feature\maintenance_schedule;

use DateTime;
use lms\feature\locomotive_management\entities\ILocomotiveRepository;
use lms\feature\locomotive_management\entities\Locomotive;
use lms\feature\maintenance_schedule\entities\IScheduleRepository;
use lms\feature\maintenance_schedule\entities\Schedule;

enum ScheduleResult
{
    case Success;
    case ScheduleUnavailable;
    case LocomotiveNotFound;
    case LocomotiveUnscheduled;
    case IsScheduled;
    case InvalidRange;
}

class Scheduler
{
    private ILocomotiveRepository $_locomotives;
    private IScheduleRepository $_schedule;

    function __construct(ILocomotiveRepository $_locomotives, IScheduleRepository $_schedule)
    {
        $this->_locomotives = $_locomotives;
        $this->_schedule = $_schedule;
    }

    public static function create_inmemory()
    {
        return new InMemorySchedulerBuilder();
    }

    /**
     * Cek apakah rentang waktu sudah digunakan oleh lokomotif YANG SAMA.
     * Hanya jadwal dengan locomotive_id yang sama yang diperiksa.
     */
    private function is_unavailable(DateTime $start, DateTime $end, int $locomotive_id, ?int $exclude_id = null)
    {
        return count(array_filter($this->_schedule->getAll(), function (Schedule $s) use ($start, $end, $locomotive_id, $exclude_id) {
            // DEF-07: abaikan jadwal yang sedang diedit
            if ($exclude_id !== null && $s->id === $exclude_id) {
                return false;
            }
            // Abaikan jadwal milik lokomotif lain
            if ($s->locomotive_id !== $locomotive_id) {
                return false;
            }
            // Deteksi overlap
            return ($start >= $s->start && $start <= $s->end) ||
                   ($end >= $s->start && $end <= $s->end) ||
                   ($start <= $s->start && $end >= $s->end);
        })) > 0;
    }

    function add_schedule(int $locomotive_id, DateTime $start, DateTime $end)
    {
        // DEF-06: tanggal selesai tidak boleh sebelum tanggal mulai
        if ($end < $start) {
            return ScheduleResult::InvalidRange;
        }

        // Sekarang memeriksa hanya untuk lokomotif yang sama
        if ($this->is_unavailable($start, $end, $locomotive_id)) {
            return ScheduleResult::ScheduleUnavailable;
        }

        if ($this->_locomotives->get($locomotive_id) == null) {
            return ScheduleResult::LocomotiveNotFound;
        }

        $latest_id = $this->_schedule->count();

        $this->_schedule->insert($latest_id + 1, clone $start, clone $end, $locomotive_id);

        return ScheduleResult::Success;
    }

    function edit_schedule(int $locomotive_id, DateTime $start, DateTime $end)
    {
        $schedule = array_filter($this->_schedule->getAll(), function (Schedule $s) use ($locomotive_id) {
            return $s->locomotive_id == $locomotive_id;
        });

        if (count($schedule) == 0) {
            return ScheduleResult::LocomotiveUnscheduled;
        }

        if ($end < $start) {                                  // DEF-06
            return ScheduleResult::InvalidRange;
        }

        $schedule = array_values($schedule)[0];

        // DEF-07: cek bentrok dengan jadwal LAIN saja (jadwal ini dikecualikan)
        if ($this->is_unavailable($start, $end, $locomotive_id, $schedule->id)) {
            return ScheduleResult::ScheduleUnavailable;
        }

        $this->_schedule->update($schedule->id, clone $start, clone $end, $locomotive_id);

        return ScheduleResult::Success;
    }
}
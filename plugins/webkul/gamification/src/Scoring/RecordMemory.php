<?php

namespace Webkul\Gamification\Scoring;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Webkul\Gamification\Models\FirstSeen;

/**
 * Keeps what a task or an activity looked like when the game first saw it.
 *
 * The deadline and the maker of a record can be changed on the record itself, by the very
 * person who would score. So the game writes both down in its own table and judges against
 * that: of every deadline it has seen it keeps the earliest, and it keeps the maker it saw first.
 */
class RecordMemory
{
    /**
     * Note the deadline days a record has now, or had a moment ago, and who made it.
     * A later deadline never replaces an earlier one; the maker is only written the first time.
     *
     * @param  array<int, string|null>  $deadlineDays  calendar days (Y-m-d) in the game time zone
     */
    public function remember(Model $subject, array $deadlineDays, ?int $madeById = null): void
    {
        $days = array_filter($deadlineDays);
        $earliest = $days === [] ? null : min($days);

        $row = $this->find($subject);

        if ($row === null) {
            try {
                FirstSeen::query()->create([
                    'subject_table' => $subject->getTable(),
                    'subject_id'    => $subject->getKey(),
                    'deadline_on'   => $earliest,
                    'made_by_id'    => $madeById,
                ]);

                return;
            } catch (UniqueConstraintViolationException) {
                $row = $this->find($subject);
            }
        }

        if ($row === null || $earliest === null) {
            return;
        }

        if ($row->deadline_on === null || $earliest < $row->deadline_on->toDateString()) {
            $row->update(['deadline_on' => $earliest]);
        }
    }

    /**
     * The earliest deadline day the record ever had, counting the one it has now.
     * Null when the record never had a deadline.
     */
    public function earliestDeadline(Model $subject, ?string $currentDay): ?string
    {
        $days = array_filter([
            $this->find($subject)?->deadline_on?->toDateString(),
            $currentDay,
        ]);

        return $days === [] ? null : min($days);
    }

    /**
     * Who made the record when the game first saw it, if the game saw it being made.
     */
    public function madeBy(Model $subject): ?int
    {
        $madeById = $this->find($subject)?->made_by_id;

        return $madeById === null ? null : (int) $madeById;
    }

    /**
     * Drop the note of a record that is gone for good.
     */
    public function forget(Model $subject): void
    {
        FirstSeen::query()->forSubject($subject)->delete();
    }

    protected function find(Model $subject): ?FirstSeen
    {
        return FirstSeen::query()->forSubject($subject)->first();
    }
}

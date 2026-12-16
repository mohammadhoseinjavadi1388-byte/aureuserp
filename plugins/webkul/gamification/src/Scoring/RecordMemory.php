<?php

namespace Webkul\Gamification\Scoring;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Webkul\Gamification\Models\FirstSeen;

/**
 * Keeps what a task or an activity looked like when the game first saw it.
 *
 * The deadline and the maker of a record can be changed on the record itself, by the very
 * person who would score. So the game writes both down in its own table and judges against
 * that: of every deadline it has seen it keeps the earliest, and it keeps the maker it saw first.
 *
 * Each time the kept deadline is filled in or moved earlier, the game also notes when that
 * happened and who was logged in, so a deadline typed in just before finishing can be told apart.
 */
class RecordMemory
{
    /**
     * Note the deadline day a record has now, the one it had a moment ago, and who made it.
     * A later deadline never replaces an earlier one; the maker is only written the first time.
     *
     * Only the day set just now is stamped with the moment and the person. A day the record
     * already had before is a deadline the game did not see being set, so it is kept unstamped
     * and judged as before.
     *
     * @param  string|null  $deadlineDay  the calendar day (Y-m-d, game time zone) the record has now
     * @param  string|null  $previousDeadlineDay  the calendar day it had a moment ago, when it just changed
     */
    public function remember(Model $subject, ?string $deadlineDay, ?string $previousDeadlineDay = null, ?int $madeById = null): void
    {
        $deadlineDay = $deadlineDay ?: null;
        $previousDeadlineDay = $previousDeadlineDay ?: null;

        $row = $this->find($subject);

        if ($row === null) {
            try {
                FirstSeen::query()->create([
                    'subject_table' => $subject->getTable(),
                    'subject_id'    => $subject->getKey(),
                    'made_by_id'    => $madeById,
                    ...$this->earliestOf($deadlineDay, $previousDeadlineDay),
                ]);

                return;
            } catch (UniqueConstraintViolationException) {
                $row = $this->find($subject);
            }
        }

        if ($row === null) {
            return;
        }

        $kept = $row->deadline_on?->toDateString();
        $changes = [];

        if ($previousDeadlineDay !== null && ($kept === null || $previousDeadlineDay < $kept)) {
            $kept = $previousDeadlineDay;
            $changes = $this->unstamped($previousDeadlineDay);
        }

        if ($deadlineDay !== null && ($kept === null || $deadlineDay < $kept)) {
            $changes = $this->stamped($deadlineDay);
        }

        if ($changes !== []) {
            $row->update($changes);
        }
    }

    /**
     * The earliest deadline day the record ever had, counting the one it has now.
     * Null when the record never had a deadline.
     */
    public function earliestDeadline(Model $subject, ?string $currentDay): ?string
    {
        return $this->deadlineNote($subject, $currentDay)['day'];
    }

    /**
     * The earliest deadline day the record ever had, counting the one it has now, with when
     * the game noted it and who set it. Both are null for a deadline the game did not see
     * being set: one from before the game noted this, or one the record has now that the
     * game missed.
     *
     * @return array{day: string|null, noted_at: CarbonInterface|null, set_by_id: int|null}
     */
    public function deadlineNote(Model $subject, ?string $currentDay): array
    {
        $row = $this->find($subject);
        $kept = $row?->deadline_on?->toDateString();

        if ($currentDay !== null && ($kept === null || $currentDay < $kept)) {
            return ['day' => $currentDay, 'noted_at' => null, 'set_by_id' => null];
        }

        return [
            'day'       => $kept,
            'noted_at'  => $row?->deadline_noted_at,
            'set_by_id' => $row?->deadline_set_by_id === null ? null : (int) $row->deadline_set_by_id,
        ];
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

    /**
     * The columns for a record seen for the first time: the earlier of the two days, stamped
     * only when it is the day set just now.
     *
     * @return array<string, mixed>
     */
    protected function earliestOf(?string $deadlineDay, ?string $previousDeadlineDay): array
    {
        if ($previousDeadlineDay !== null && ($deadlineDay === null || $previousDeadlineDay <= $deadlineDay)) {
            return $this->unstamped($previousDeadlineDay);
        }

        return $deadlineDay === null ? ['deadline_on' => null] : $this->stamped($deadlineDay);
    }

    /**
     * @return array<string, mixed>
     */
    protected function stamped(string $day): array
    {
        return [
            'deadline_on'        => $day,
            'deadline_noted_at'  => now(),
            'deadline_set_by_id' => Auth::id(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function unstamped(string $day): array
    {
        return [
            'deadline_on'        => $day,
            'deadline_noted_at'  => null,
            'deadline_set_by_id' => null,
        ];
    }
}

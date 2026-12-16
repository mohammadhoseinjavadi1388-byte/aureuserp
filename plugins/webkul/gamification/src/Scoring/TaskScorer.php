<?php

namespace Webkul\Gamification\Scoring;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Services\Clock;
use Webkul\Gamification\Services\Ledger;
use Webkul\Gamification\Settings\GamificationSettings;
use Webkul\Project\Enums\TaskState;
use Webkul\Project\Models\Task;

/**
 * A task finished on or before its deadline scores for each person assigned to it, when
 * someone else made the task and the person has been on it for a while.
 *
 * A task a person made for themselves never scores, however old it is. A task with no
 * deadline cannot be "on time", so it does not score either. The deadline that counts is
 * the earliest one the task ever had, compared as a calendar day in the game time zone:
 * a task due today is on time all day, and moving the deadline later changes nothing.
 *
 * That earliest deadline counts as no deadline for a person who set it themselves, or when
 * it was written down less than the waiting time before the task was finished: a date typed
 * in just before closing proves nothing. A deadline the game did not see being set (one from
 * before it noted who set deadlines) is judged as before.
 */
class TaskScorer
{
    public function __construct(
        protected Ledger $ledger,
        protected Clock $clock,
        protected RecordMemory $memory,
    ) {}

    public function sync(Task $task): void
    {
        if ($task->state !== TaskState::DONE) {
            $this->ledger->reverse(PointRule::TaskDone, $task);

            return;
        }

        $madeById = $this->memory->madeBy($task) ?? ($task->creator_id ? (int) $task->creator_id : null);
        $oldEnough = now()->subMinutes((int) settings(GamificationSettings::class)->self_made_delay_minutes);
        $deadline = $this->deadlineOf($task);
        $isOnTime = $this->isOnTime($deadline['day']);

        foreach ($this->assignments($task) as $userId => $assignedAt) {
            rescue(function () use ($task, $userId, $assignedAt, $madeById, $oldEnough, $deadline, $isOnTime): void {
                $isEarned = $isOnTime
                    && $this->isDeadlineGiven($deadline, $userId, $oldEnough)
                    && $madeById !== $userId
                    && $this->isOldEnough($task->created_at, $oldEnough)
                    && $this->isOldEnough($assignedAt, $oldEnough);

                if (! $isEarned && ! $this->ledger->hasEarlierAward(PointRule::TaskDone, $task, $userId)) {
                    return;
                }

                $this->ledger->award(PointRule::TaskDone, $task, $userId, [
                    'label' => $task->title,
                ]);
            });
        }
    }

    /**
     * The earliest deadline the task ever had, with when the game noted it and who set it.
     *
     * @return array{day: string|null, noted_at: CarbonInterface|null, set_by_id: int|null}
     */
    protected function deadlineOf(Task $task): array
    {
        $currentDay = $task->deadline
            ? $this->clock->dayOf($task->deadline)->toDateString()
            : null;

        return $this->memory->deadlineNote($task, $currentDay);
    }

    /**
     * Late only once the game's calendar day is past the day of the earliest deadline.
     */
    protected function isOnTime(?string $deadlineDay): bool
    {
        return $deadlineDay !== null
            && $this->clock->today()->toDateString() <= $deadlineDay;
    }

    /**
     * Whether the earliest deadline is one the person was given: not set by the person, and
     * written down at least the waiting time before the task was finished.
     *
     * @param  array{day: string|null, noted_at: CarbonInterface|null, set_by_id: int|null}  $deadline
     */
    protected function isDeadlineGiven(array $deadline, int $userId, CarbonInterface $oldEnough): bool
    {
        return $deadline['set_by_id'] !== $userId
            && $this->isOldEnough($deadline['noted_at'], $oldEnough);
    }

    /**
     * A moment that was never written down (rows older than the timestamps) counts as old enough.
     */
    protected function isOldEnough(?CarbonInterface $moment, CarbonInterface $oldEnough): bool
    {
        return $moment === null || $moment->lessThanOrEqualTo($oldEnough);
    }

    /**
     * The people on the task, each with the moment they were put on it.
     *
     * @return array<int, CarbonInterface|null>
     */
    protected function assignments(Task $task): array
    {
        $assignments = [];

        foreach ($task->users()->newPivotQuery()->get(['user_id', 'created_at']) as $row) {
            $assignments[(int) $row->user_id] = $row->created_at ? Carbon::parse($row->created_at) : null;
        }

        return $assignments;
    }
}

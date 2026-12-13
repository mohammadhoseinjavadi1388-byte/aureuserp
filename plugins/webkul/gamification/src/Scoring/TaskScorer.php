<?php

namespace Webkul\Gamification\Scoring;

use Illuminate\Support\Facades\DB;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Services\Ledger;
use Webkul\Gamification\Settings\GamificationSettings;
use Webkul\Project\Enums\TaskState;
use Webkul\Project\Models\Task;

/**
 * A task finished on or before its deadline scores for each person assigned to it.
 * A task someone made for themselves a moment ago does not: it has to have existed for a while.
 */
class TaskScorer
{
    public function __construct(protected Ledger $ledger) {}

    public function sync(Task $task): void
    {
        if ($task->state !== TaskState::DONE) {
            $this->ledger->reverse(PointRule::TaskDone, $task);

            return;
        }

        if ($task->deadline && now()->greaterThan($task->deadline)) {
            return;
        }

        $assigneeIds = DB::table('projects_task_users')
            ->where('task_id', $task->getKey())
            ->pluck('user_id');

        $matureSince = now()->subMinutes((int) settings(GamificationSettings::class)->self_made_delay_minutes);

        foreach ($assigneeIds as $userId) {
            $isSelfMade = (int) $task->creator_id === (int) $userId;

            if ($isSelfMade && $task->created_at?->greaterThan($matureSince)) {
                continue;
            }

            $this->ledger->award(PointRule::TaskDone, $task, (int) $userId, [
                'label' => $task->title,
            ]);
        }
    }
}

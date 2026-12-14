<?php

namespace Webkul\Gamification\Scoring;

use Illuminate\Support\Str;
use Webkul\Chatter\Models\Message;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Services\Clock;
use Webkul\Gamification\Services\Ledger;
use Webkul\Gamification\Settings\GamificationSettings;

/**
 * A planned activity has no "done" column in this ERP: finishing one posts a comment
 * and then deletes the activity, while cancelling only deletes it. So an activity counts
 * as done when its deletion follows, within a few seconds and on the same record, a
 * comment that starts the way the "mark as done" action writes it.
 *
 * A finished activity scores for the person it was assigned to when all of this holds:
 * someone else scheduled it for them, it has existed for a while, they marked it done
 * themselves, and that happened on or before the earliest due date it ever had.
 * An activity a person scheduled for themselves never scores.
 */
class ActivityScorer
{
    protected const MATCH_WINDOW_SECONDS = 10;

    /**
     * @var array<string, array<int, array{body: string, at: float}>>
     */
    protected array $recentComments = [];

    /**
     * @var array<int, callable(Message): void>
     */
    protected array $doneCallbacks = [];

    public function __construct(
        protected Ledger $ledger,
        protected Clock $clock,
        protected RecordMemory $memory,
    ) {}

    /**
     * Let other parts of the game (the Today page's commitments) hear about a finished activity.
     *
     * @param  callable(Message): void  $callback
     */
    public function whenDone(callable $callback): void
    {
        $this->doneCallbacks[] = $callback;
    }

    public function created(Message $message): void
    {
        if ($message->type !== 'comment') {
            return;
        }

        $this->recentComments[$this->recordKey($message)][] = [
            'body' => (string) $message->body,
            'at'   => microtime(true),
        ];
    }

    /**
     * Asked at the moment an activity is deleted: was it finished, or only cancelled?
     * Answered from the comments this request has seen, so it writes nothing and locks
     * nothing. The matching comment is used up by the answer.
     */
    public function wasMarkedDone(Message $activity): bool
    {
        $prefix = $activity->activityType?->name
            ? $activity->activityType->name.' done'
            : (string) $activity->summary;

        if ($prefix === '') {
            return false;
        }

        $key = $this->recordKey($activity);
        $threshold = microtime(true) - self::MATCH_WINDOW_SECONDS;

        foreach (array_reverse($this->recentComments[$key] ?? [], preserve_keys: true) as $index => $comment) {
            if ($comment['at'] < $threshold || ! Str::startsWith($comment['body'], $prefix)) {
                continue;
            }

            unset($this->recentComments[$key][$index]);

            return true;
        }

        return false;
    }

    /**
     * The activity was marked done and the ERP has committed that.
     *
     * @param  int|null  $doneById  the person who was logged in when it was marked done
     */
    public function done(Message $activity, ?int $doneById): void
    {
        foreach ($this->doneCallbacks as $callback) {
            $callback($activity);
        }

        rescue(fn () => $this->score($activity, $doneById));

        $this->memory->forget($activity);
    }

    /**
     * The activity was deleted without being done. Nothing scores; the game's note of it goes too.
     */
    public function cancelled(Message $activity): void
    {
        $this->memory->forget($activity);
    }

    protected function score(Message $activity, ?int $doneById): void
    {
        $userId = (int) $activity->assigned_to;

        if ($userId === 0 || $doneById !== $userId) {
            return;
        }

        $scheduledById = $this->memory->madeBy($activity) ?? ($activity->causer_id ? (int) $activity->causer_id : null);

        if ($scheduledById === $userId || ! $this->isOldEnough($activity) || ! $this->isOnTime($activity)) {
            return;
        }

        $this->ledger->award(PointRule::ActivityDone, $activity, $userId, [
            'label' => $activity->summary ?: $activity->activityType?->name,
            'meta'  => [
                'record_type' => $activity->messageable_type,
                'record_id'   => $activity->messageable_id,
            ],
        ]);
    }

    /**
     * Late only once the game's calendar day is past the earliest due date the activity ever had.
     * An activity that never had a due date cannot be "on time".
     */
    protected function isOnTime(Message $activity): bool
    {
        $deadlineDay = $this->memory->earliestDeadline($activity, $activity->date_deadline?->toDateString());

        return $deadlineDay !== null
            && $this->clock->today()->toDateString() <= $deadlineDay;
    }

    /**
     * Work given by someone else must have existed for a while before it can score.
     */
    protected function isOldEnough(Message $activity): bool
    {
        if (! $activity->created_at) {
            return true;
        }

        $delay = (int) settings(GamificationSettings::class)->self_made_delay_minutes;

        return $activity->created_at->lessThanOrEqualTo(now()->subMinutes($delay));
    }

    protected function recordKey(Message $message): string
    {
        return $message->messageable_type.'#'.$message->messageable_id;
    }
}

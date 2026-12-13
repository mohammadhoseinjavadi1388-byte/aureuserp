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

    public function deleted(Message $activity): void
    {
        if ($activity->type !== 'activity' || ! $this->wasMarkedDone($activity)) {
            return;
        }

        foreach ($this->doneCallbacks as $callback) {
            $callback($activity);
        }

        if (! $activity->assigned_to || ! $this->isOnTime($activity) || ! $this->isMature($activity)) {
            return;
        }

        $this->ledger->award(PointRule::ActivityDone, $activity, (int) $activity->assigned_to, [
            'label' => $activity->summary ?: $activity->activityType?->name,
            'meta'  => [
                'record_type' => $activity->messageable_type,
                'record_id'   => $activity->messageable_id,
            ],
        ]);
    }

    protected function wasMarkedDone(Message $activity): bool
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

    protected function isOnTime(Message $activity): bool
    {
        if (! $activity->date_deadline) {
            return true;
        }

        return $this->clock->today()->toDateString() <= $activity->date_deadline->toDateString();
    }

    /**
     * Something a person scheduled for themselves must have existed for a while before it scores.
     */
    protected function isMature(Message $activity): bool
    {
        $isSelfMade = (int) $activity->causer_id === (int) $activity->assigned_to;

        if (! $isSelfMade || ! $activity->created_at) {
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

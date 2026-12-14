<?php

namespace Webkul\Gamification\Services;

use Filament\Notifications\Notification;
use Webkul\Gamification\Models\PointEntry;
use Webkul\Security\Models\User;

/**
 * The moments worth telling a person about. Private to that person: a notice in their
 * own bell, never a post others can see.
 */
class Milestones
{
    protected const NAMED_LEVELS = 7;

    public function __construct(protected Progress $progress) {}

    /**
     * Tell the person when the points they just earned carried them into a level they
     * have never held before. Written straight away, so the notice does not wait for a
     * queue worker to be running.
     *
     * The level before is read from the highest total the person ever had, not from the
     * total of a moment ago. Points that were taken back and are given again bring the
     * total back to where it already was, so they never announce the same level twice.
     */
    public function afterAward(PointEntry $entry): void
    {
        if ($entry->points <= 0) {
            return;
        }

        $running = 0;
        $highest = 0;

        $earlierPoints = PointEntry::query()
            ->where('user_id', $entry->user_id)
            ->where('id', '<', $entry->getKey())
            ->orderBy('id')
            ->pluck('points');

        foreach ($earlierPoints as $points) {
            $running += (int) $points;
            $highest = max($highest, $running);
        }

        $levelBefore = $this->progress->level($highest)['level'];
        $levelAfter = $this->progress->level($running + $entry->points)['level'];

        if ($levelAfter <= $levelBefore) {
            return;
        }

        $user = User::query()->find($entry->user_id);

        if ($user === null) {
            return;
        }

        $locale = $user->language ?: config('app.locale');

        $notice = Notification::make()
            ->success()
            ->title(__('gamification::filament/pages/today.notifications.level-up.title', ['level' => $levelAfter], $locale))
            ->body(__('gamification::filament/pages/today.notifications.level-up.body', [
                'name' => __('gamification::filament/pages/today.level.names.'.min($levelAfter, self::NAMED_LEVELS), [], $locale),
            ], $locale));

        $user->notifyNow($notice->toDatabase());
    }
}

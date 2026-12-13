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
     * Tell the person when the points they just earned carried them into a new level.
     * Written straight away, so the notice does not wait for a queue worker to be running.
     */
    public function afterAward(PointEntry $entry): void
    {
        if ($entry->points <= 0) {
            return;
        }

        $total = $this->progress->totalPoints($entry->user_id);
        $levelBefore = $this->progress->level($total - $entry->points)['level'];
        $levelAfter = $this->progress->level($total)['level'];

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

<?php

namespace Webkul\Gamification\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Webkul\Gamification\Settings\GamificationSettings;

/**
 * The game's idea of "today". A day starts and ends in the configured time zone,
 * not in the server's, so a streak does not break at 3:30 in the morning in Tehran.
 * Without a zone of its own the game uses the zone every screen shows times in.
 */
class Clock
{
    public function timezone(): string
    {
        return settings(GamificationSettings::class)->timezone
            ?: config('app.display_timezone')
            ?: config('app.timezone');
    }

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone());
    }

    public function today(): CarbonImmutable
    {
        return $this->now()->startOfDay();
    }

    public function dayOf(CarbonInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->setTimezone($this->timezone())->startOfDay();
    }

    public function isWorkDay(CarbonInterface $day): bool
    {
        return in_array($day->dayOfWeek, array_map('intval', settings(GamificationSettings::class)->work_days), true);
    }

    /**
     * The most recent working day strictly before the given day.
     */
    public function previousWorkDay(CarbonInterface $day): CarbonImmutable
    {
        $cursor = CarbonImmutable::instance($day)->startOfDay();

        for ($step = 0; $step < 14; $step++) {
            $cursor = $cursor->subDay();

            if ($this->isWorkDay($cursor)) {
                return $cursor;
            }
        }

        return $cursor;
    }
}

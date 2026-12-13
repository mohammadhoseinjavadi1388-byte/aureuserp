<?php

namespace Webkul\Gamification\Settings;

use Spatie\LaravelSettings\Settings;

class GamificationSettings extends Settings
{
    public int $points_invoice_paid;

    public int $points_order_confirmed;

    public int $points_opportunity_won;

    public int $points_activity_done;

    public int $points_task_done;

    public int $daily_cap_opportunity_won;

    public int $daily_cap_activity_done;

    public int $daily_cap_task_done;

    /**
     * Work a person planned for themselves scores only if it existed this long before it was finished.
     */
    public int $self_made_delay_minutes;

    /**
     * Carbon day-of-week numbers (0 = Sunday … 6 = Saturday) that count as working days.
     *
     * @var array<int, int>
     */
    public array $work_days;

    public int $streak_freezes_per_month;

    public string $timezone;

    /**
     * Lifetime points needed to reach each level, lowest first. The first value is 0.
     *
     * @var array<int, int>
     */
    public array $level_thresholds;

    /**
     * Money rules score only when someone other than the person credited recorded the proof.
     */
    public bool $two_person_rule;

    /**
     * Whether the team goal shows money amounts to everyone, or only a percentage.
     */
    public bool $show_goal_amounts;

    public static function group(): string
    {
        return 'gamification';
    }
}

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
     * How many different invoices can score for one person in one day.
     */
    public int $daily_cap_invoice_paid;

    /**
     * How many different sales orders can score for one person in one day.
     */
    public int $daily_cap_order_confirmed;

    /**
     * Minutes that work given by someone else must exist before finishing it can score; on a task the
     * person must also have been on it this long. Work a person makes for themselves never scores.
     * The property keeps its old name so stored settings stay valid.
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
     * A paid invoice scores only when the salesperson recorded no more than half of the money paid on it.
     * The sales order rule always needs its first invoice posted by someone else, whatever this says,
     * and an opportunity scores only through an order that scored for the same salesperson.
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

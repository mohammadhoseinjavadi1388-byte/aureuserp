<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('gamification.points_invoice_paid', 30);
        $this->migrator->add('gamification.points_order_confirmed', 10);
        $this->migrator->add('gamification.points_opportunity_won', 5);
        $this->migrator->add('gamification.points_activity_done', 3);
        $this->migrator->add('gamification.points_task_done', 5);
        $this->migrator->add('gamification.daily_cap_opportunity_won', 3);
        $this->migrator->add('gamification.daily_cap_activity_done', 5);
        $this->migrator->add('gamification.daily_cap_task_done', 5);
        $this->migrator->add('gamification.self_made_delay_minutes', 60);
        $this->migrator->add('gamification.work_days', [6, 0, 1, 2, 3, 4]);
        $this->migrator->add('gamification.streak_freezes_per_month', 2);
        $this->migrator->add('gamification.timezone', 'Asia/Tehran');
        $this->migrator->add('gamification.level_thresholds', [0, 50, 150, 400, 900, 1800, 3500]);
        $this->migrator->add('gamification.two_person_rule', true);
        $this->migrator->add('gamification.show_goal_amounts', false);
    }

    public function down(): void
    {
        $this->migrator->delete('gamification.points_invoice_paid');
        $this->migrator->delete('gamification.points_order_confirmed');
        $this->migrator->delete('gamification.points_opportunity_won');
        $this->migrator->delete('gamification.points_activity_done');
        $this->migrator->delete('gamification.points_task_done');
        $this->migrator->delete('gamification.daily_cap_opportunity_won');
        $this->migrator->delete('gamification.daily_cap_activity_done');
        $this->migrator->delete('gamification.daily_cap_task_done');
        $this->migrator->delete('gamification.self_made_delay_minutes');
        $this->migrator->delete('gamification.work_days');
        $this->migrator->delete('gamification.streak_freezes_per_month');
        $this->migrator->delete('gamification.timezone');
        $this->migrator->delete('gamification.level_thresholds');
        $this->migrator->delete('gamification.two_person_rule');
        $this->migrator->delete('gamification.show_goal_amounts');
    }
};

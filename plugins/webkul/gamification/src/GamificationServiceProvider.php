<?php

namespace Webkul\Gamification;

use Filament\Panel;
use Webkul\Gamification\Scoring\ActivityScorer;
use Webkul\Gamification\Scoring\EventRegistrar;
use Webkul\PluginManager\Console\Commands\InstallCommand;
use Webkul\PluginManager\Console\Commands\UninstallCommand;
use Webkul\PluginManager\Package;
use Webkul\PluginManager\PackageServiceProvider;

class GamificationServiceProvider extends PackageServiceProvider
{
    public static string $name = 'gamification';

    public static string $viewNamespace = 'gamification';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasMigrations([
                '2026_12_13_100001_create_gamification_point_entries_table',
                '2026_12_13_100002_create_gamification_commitments_table',
                '2026_12_13_100003_create_gamification_goals_table',
                '2026_12_13_100020_add_unique_keys_to_gamification_point_entries_table',
                '2026_12_13_100021_create_gamification_first_seen_table',
                '2026_12_13_100030_stamp_company_on_gamification_goals_table',
                '2026_12_14_100040_add_deadline_stamp_to_gamification_first_seen_table',
            ])
            ->runsMigrations()
            ->hasSettings([
                '2026_12_13_100010_create_gamification_settings',
                '2026_12_14_100041_add_money_daily_caps_to_gamification_settings',
                '2026_12_15_100501_set_gamification_work_days_to_saturday_through_wednesday',
            ])
            ->runsSettings()
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->runsMigrations();
            })
            ->hasUninstallCommand(function (UninstallCommand $command) {})
            ->icon('gamification');
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(ActivityScorer::class);

        $this->app->singleton(EventRegistrar::class);

        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(GamificationPlugin::make());
        });
    }

    public function packageBooted(): void
    {
        if (! Package::isPluginInstalled(static::$name)) {
            return;
        }

        $this->app->make(EventRegistrar::class)->register();
    }
}

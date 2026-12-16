<?php

namespace Webkul\Gamification;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Webkul\PluginManager\Package;

class GamificationPlugin implements Plugin
{
    public function getId(): string
    {
        return 'gamification';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public function register(Panel $panel): void
    {
        if (! Package::isPluginInstalled($this->getId())) {
            return;
        }

        $panel
            ->when($panel->getId() == 'admin', function (Panel $panel) {
                $panel
                    ->discoverPages(
                        in: __DIR__.'/Filament/Pages',
                        for: 'Webkul\\Gamification\\Filament\\Pages'
                    )
                    ->discoverResources(
                        in: __DIR__.'/Filament/Clusters/Settings/Resources',
                        for: 'Webkul\\Gamification\\Filament\\Clusters\\Settings\\Resources'
                    )
                    ->discoverPages(
                        in: __DIR__.'/Filament/Clusters/Settings/Pages',
                        for: 'Webkul\\Gamification\\Filament\\Clusters\\Settings\\Pages'
                    );
            });
    }

    public function boot(Panel $panel): void
    {
        //
    }
}

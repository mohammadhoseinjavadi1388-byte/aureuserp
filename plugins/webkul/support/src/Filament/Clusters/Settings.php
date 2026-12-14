<?php

namespace Webkul\Support\Filament\Clusters;

use Filament\Clusters\Cluster;
use Webkul\Support\Enums\NavigationGroup;
use Webkul\Support\Filament\Concerns\GuardsClusterAccess;

class Settings extends Cluster
{
    use GuardsClusterAccess;

    protected static ?int $navigationSort = 1000;

    public static function getNavigationLabel(): string
    {
        return __('support::filament/clusters/settings/pages/settings.navigation.title');
    }

    public static function getClusterBreadcrumb(): ?string
    {
        return __('support::filament/clusters/settings/pages/settings.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Setting;
    }
}

<?php

namespace Webkul\Support\Filament\Concerns;

use Illuminate\Contracts\Support\Htmlable;

/**
 * A cluster opens only for a person who can reach at least one page listed inside it.
 *
 * Filament's cluster page has no access check of its own: when none of its pages is
 * reachable it renders an empty page. With this trait the cluster answers 403, and its
 * navigation item and app launcher tile are not shown. Its title is the translated
 * navigation label instead of the class name.
 */
trait GuardsClusterAccess
{
    public static function canAccess(): bool
    {
        return static::canAccessClusteredComponents();
    }

    /**
     * Only components listed in the cluster's own navigation count, because the cluster page
     * sends the person to the first of them. A hidden helper resource does not open a cluster.
     */
    public static function canAccessClusteredComponents(): bool
    {
        foreach (static::getClusteredComponents() as $component) {
            if ($component::shouldRegisterNavigation() && $component::canAccess()) {
                return true;
            }
        }

        return false;
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }
}

<?php

namespace Webkul\Support\Filament\Concerns;

use UnitEnum;
use Webkul\Support\Enums\NavigationGroup;

/**
 * Lets a page keep its sub-navigation group in the `$navigationGroup` property as a
 * NavigationGroup case and shows it under that module's translated name.
 *
 * The label is returned as plain text, so the group stays icon-less next to items that
 * carry their own icons, and a child page that sets the property to null stays ungrouped.
 */
trait HasTranslatedNavigationGroup
{
    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $group = static::$navigationGroup;

        return $group instanceof NavigationGroup ? $group->getLabel() : $group;
    }
}

<?php

namespace Webkul\Gamification\Filament\Clusters\Settings\Resources\GoalResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Webkul\Gamification\Filament\Clusters\Settings\Resources\GoalResource;

class ManageGoals extends ManageRecords
{
    protected static string $resource = GoalResource::class;

    /**
     * One translated crumb, as on the game settings page. The shared Settings cluster has no
     * translated crumb of its own and ManageRecords adds an empty one for the list.
     *
     * @return array<int|string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            GoalResource::getPluralModelLabel(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('gamification::filament/clusters/settings/resources/goal.actions.create')),
        ];
    }
}

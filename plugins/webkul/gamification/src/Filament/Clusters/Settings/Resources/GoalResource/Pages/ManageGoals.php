<?php

namespace Webkul\Gamification\Filament\Clusters\Settings\Resources\GoalResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Webkul\Gamification\Filament\Clusters\Settings\Resources\GoalResource;

class ManageGoals extends ManageRecords
{
    protected static string $resource = GoalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('gamification::filament/clusters/settings/resources/goal.actions.create')),
        ];
    }
}

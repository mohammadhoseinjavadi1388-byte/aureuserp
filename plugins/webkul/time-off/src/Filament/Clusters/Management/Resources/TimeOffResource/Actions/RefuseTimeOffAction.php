<?php

namespace Webkul\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;
use Webkul\TimeOff\Models\Leave;
use Webkul\TimeOff\Services\LeaveApproval;

/**
 * Refuses a waiting request. Shown only to managers who may update the request, and only while it waits.
 */
class RefuseTimeOffAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'time-off.refuse';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->label(__('time-off::filament/clusters/management/resources/time-off.table.actions.refused.title'))
            ->visible(fn (Leave $record): bool => LeaveApproval::canDecide($record))
            ->action(function (Leave $record, Component $livewire): void {
                LeaveApproval::refuse($record);

                Notification::make()
                    ->success()
                    ->title(__('time-off::filament/clusters/management/resources/time-off.table.actions.refused.notification.title'))
                    ->body(__('time-off::filament/clusters/management/resources/time-off.table.actions.refused.notification.body'))
                    ->send();

                if (method_exists($livewire, 'refreshFormData')) {
                    $livewire->refreshFormData(['state']);
                }
            });
    }
}

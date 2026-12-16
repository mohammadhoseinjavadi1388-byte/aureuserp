<?php

namespace Webkul\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;
use Webkul\TimeOff\Enums\State;
use Webkul\TimeOff\Models\Leave;
use Webkul\TimeOff\Services\LeaveApproval;

/**
 * Gives the next approval of a waiting request: the first of two for a type that needs both approvals,
 * otherwise the final one. Shown only to managers who may update the request, and only while it waits.
 */
class ApproveTimeOffAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'time-off.approve';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->label(fn (Leave $record): string => $record->state === State::VALIDATE_ONE
                ? __('time-off::filament/clusters/management/resources/time-off.table.actions.approve.title.validate')
                : __('time-off::filament/clusters/management/resources/time-off.table.actions.approve.title.approve'))
            ->visible(fn (Leave $record): bool => LeaveApproval::canDecide($record))
            ->action(function (Leave $record, Component $livewire): void {
                $reached = LeaveApproval::approve($record);

                $notification = $reached === State::VALIDATE_ONE ? 'first-approval' : 'notification';

                Notification::make()
                    ->success()
                    ->title(__('time-off::filament/clusters/management/resources/time-off.table.actions.approve.'.$notification.'.title'))
                    ->body(__('time-off::filament/clusters/management/resources/time-off.table.actions.approve.'.$notification.'.body'))
                    ->send();

                if (method_exists($livewire, 'refreshFormData')) {
                    $livewire->refreshFormData(['state', 'first_approver_id', 'second_approver_id']);
                }
            });
    }
}

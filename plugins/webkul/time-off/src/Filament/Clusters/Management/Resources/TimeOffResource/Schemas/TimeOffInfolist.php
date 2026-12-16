<?php

namespace Webkul\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Webkul\TimeOff\Models\Leave;
use Webkul\TimeOff\Services\LeaveApproval;
use Webkul\TimeOff\Services\LeaveDuration;

class TimeOffInfolist
{
    public static function configure(Schema $schema, array $customInfolistEntries = []): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Group::make()
                            ->schema([
                                TextEntry::make('employee.name')
                                    ->label(__('time-off::filament/clusters/management/resources/time-off.infolist.entries.employee-name'))
                                    ->icon('heroicon-o-user'),

                                TextEntry::make('department.name')
                                    ->label(__('time-off::filament/clusters/management/resources/time-off.infolist.entries.department-name'))
                                    ->icon('heroicon-o-building-office')
                                    ->placeholder('—'),

                                TextEntry::make('state')
                                    ->label(__('time-off::filament/clusters/management/resources/time-off.infolist.entries.status'))
                                    ->badge(),

                                TextEntry::make('first_approver')
                                    ->label(__('time-off::filament/clusters/management/resources/time-off.infolist.entries.first-approver'))
                                    ->icon('heroicon-o-check')
                                    ->state(fn (Leave $record): ?string => LeaveApproval::approverName($record, 'first'))
                                    ->visible(fn (TextEntry $component): bool => filled($component->getState())),

                                TextEntry::make('second_approver')
                                    ->label(__('time-off::filament/clusters/management/resources/time-off.infolist.entries.second-approver'))
                                    ->icon('heroicon-o-check-badge')
                                    ->state(fn (Leave $record): ?string => LeaveApproval::approverName($record, 'second'))
                                    ->visible(fn (TextEntry $component): bool => filled($component->getState())),

                                TextEntry::make('holidayStatus.name')
                                    ->label(__('time-off::filament/clusters/my-time/resources/my-time-off.infolist.entries.time-off-type'))
                                    ->icon('heroicon-o-calendar'),

                                TextEntry::make('request_unit_half')
                                    ->label(__('time-off::filament/clusters/my-time/resources/my-time-off.infolist.entries.half-day'))
                                    ->formatStateUsing(fn ($record): string => $record->request_unit_half ? __('time-off::filament/clusters/my-time/resources/my-time-off.infolist.entries.yes') : __('time-off::filament/clusters/my-time/resources/my-time-off.infolist.entries.no'))
                                    ->icon('heroicon-o-clock'),

                                TextEntry::make('request_date_from')
                                    ->label(__('time-off::filament/clusters/my-time/resources/my-time-off.infolist.entries.request-date-from'))
                                    ->date()
                                    ->icon('heroicon-o-calendar'),

                                TextEntry::make('request_date_to')
                                    ->label(__('time-off::filament/clusters/my-time/resources/my-time-off.infolist.entries.request-date-to'))
                                    ->date()
                                    ->hidden(fn ($record) => $record->request_unit_half)
                                    ->icon('heroicon-o-calendar'),

                                TextEntry::make('request_date_from_period')
                                    ->label(__('time-off::filament/clusters/my-time/resources/my-time-off.infolist.entries.period'))
                                    ->visible(fn ($record) => $record->request_unit_half)
                                    ->icon('heroicon-o-sun'),

                                TextEntry::make('private_name')
                                    ->label(__('time-off::filament/clusters/my-time/resources/my-time-off.infolist.entries.description'))
                                    ->icon('heroicon-o-document-text'),

                                TextEntry::make('duration_display')
                                    ->label(__('time-off::filament/clusters/my-time/resources/my-time-off.infolist.entries.requested-days'))
                                    ->formatStateUsing(fn ($record): string => LeaveDuration::describeLeave($record))
                                    ->icon('heroicon-o-calendar-days'),

                                ImageEntry::make('attachment')
                                    ->label(__('time-off::filament/clusters/my-time/resources/my-time-off.infolist.entries.attachment'))
                                    ->visible(fn ($record) => $record->holidayStatus?->support_document),

                                ...$customInfolistEntries,
                            ]),
                    ]),
            ])
            ->columns(1);
    }
}

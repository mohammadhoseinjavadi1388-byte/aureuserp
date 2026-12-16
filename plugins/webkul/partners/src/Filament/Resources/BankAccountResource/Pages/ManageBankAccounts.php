<?php

namespace Webkul\Partner\Filament\Resources\BankAccountResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Webkul\Partner\Filament\Resources\BankAccountResource;

class ManageBankAccounts extends ManageRecords
{
    protected static string $resource = BankAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('partners::filament/resources/bank-account/pages/manage-bank-accounts.header-actions.create.label'))
                ->icon('heroicon-o-plus-circle')
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('partners::filament/resources/bank-account/pages/manage-bank-accounts.header-actions.create.notification.title'))
                        ->body(__('partners::filament/resources/bank-account/pages/manage-bank-accounts.header-actions.create.notification.body')),
                ),
        ];
    }

    /**
     * After an action that adds, archives, restores or deletes accounts the whole page is drawn again, not
     * only the action's modal, so the tab counts (worked out when the tabs are drawn) show the change at
     * once instead of after a reload.
     */
    protected function afterActionCalled(Action $action): void
    {
        parent::afterActionCalled($action);

        if (! in_array($action->getName(), ['create', 'delete', 'restore', 'forceDelete'], true)) {
            return;
        }

        $this->forceRender();
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('partners::filament/resources/bank-account/pages/manage-bank-accounts.tabs.all'))
                ->badge(fn (): int => static::getResource()::getEloquentQuery()->count()),
            'archived' => Tab::make(__('partners::filament/resources/bank-account/pages/manage-bank-accounts.tabs.archived'))
                ->badge(fn (): int => static::getResource()::getEloquentQuery()->onlyTrashed()->count())
                ->modifyQueryUsing(function ($query) {
                    return $query->onlyTrashed();
                }),
        ];
    }
}

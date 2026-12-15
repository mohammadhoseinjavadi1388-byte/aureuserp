<?php

namespace Webkul\Account\Filament\Resources\InvoiceResource\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;
use Throwable;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Facades\Account as AccountFacade;
use Webkul\Account\Filament\Resources\InvoiceResource\Actions\Concerns\AuthorizesByUpdatePermission;
use Webkul\Account\Filament\Resources\InvoiceResource\Actions\Concerns\NamesDocumentKind;
use Webkul\Account\Models\Move;

class ConfirmAction extends Action
{
    use AuthorizesByUpdatePermission, NamesDocumentKind;

    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.confirm';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->authorizeByUpdatePermission();

        $this
            ->label(__('accounts::filament/resources/invoice/actions/confirm-action.title'))
            ->color('primary')
            ->action(function (Move $record, Component $livewire): void {
                $record->checked = $record->journal->auto_check_on_post;

                try {
                    $record = AccountFacade::confirmMove($record);

                    $livewire->refreshFormData(['state', 'parent_state']);

                    $livewire->dispatch('refreshInvoiceSummary');

                    Notification::make()
                        ->success()
                        ->title(__('accounts::filament/resources/invoice/actions/confirm-action.notification.success.title.'.static::documentKind($record)))
                        ->send();
                } catch (Throwable $e) {
                    Notification::make()
                        ->warning()
                        ->title(__('accounts::filament/resources/invoice/actions/confirm-action.notification.error.title'))
                        ->body($e->getMessage())
                        ->send();

                    $this->cancel(shouldRollBackDatabaseTransaction: true);
                }
            })
            ->hidden(fn (Move $record): bool => $record->state !== MoveState::DRAFT || static::waitsForAutoPost($record));
    }

    /**
     * A draft set to post itself waits for its date; every other draft can be posted by hand,
     * a future-dated one included (an accrual dated at month end). The auto_post column is a
     * boolean, so it is read as one.
     */
    protected static function waitsForAutoPost(Move $record): bool
    {
        return (bool) $record->auto_post && (bool) $record->date?->isFuture();
    }
}

<?php

namespace Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions;

use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Livewire\Component;
use Webkul\Sale\Enums\OrderState;
use Webkul\Sale\Facades\SaleOrder as SaleManagerFacade;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\Concerns\AuthorizesOrderUpdate;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\Concerns\ChoosesReachableRecipients;
use Webkul\Sale\Models\Order;

class CancelQuotationAction extends Action
{
    use AuthorizesOrderUpdate, ChoosesReachableRecipients;

    public static function getDefaultName(): ?string
    {
        return 'orders.sales.cancel';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->color('danger')
            ->label(fn (Order $record): string => $record->state === OrderState::SALE
                ? __('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.order-title')
                : __('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.title'))
            ->modalIcon('heroicon-s-x-circle')
            ->modalHeading(fn (Order $record): string => $record->state === OrderState::SALE
                ? __('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.modal.order-heading')
                : __('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.modal.heading'))
            ->modalDescription(fn (Order $record): string => $record->state === OrderState::SALE
                ? __('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.modal.order-description')
                : __('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.modal.description'))
            ->action(function (Order $record, array $data, array $arguments, Component $livewire) {
                $sendsEmail = ! ($arguments['cancel'] ?? false);

                try {
                    SaleManagerFacade::cancelSaleOrder($record, $sendsEmail ? $data : []);
                } catch (Exception $e) {
                    if (! $this->notifyFailure($record, $e)) {
                        $this->halt();
                    }

                    $livewire->refreshFormData(['state']);

                    return;
                }

                $notification = $sendsEmail ? 'send-and-cancel' : 'cancel';

                Notification::make()
                    ->success()
                    ->title(__("sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.footer-actions.{$notification}.notification.cancelled.title"))
                    ->body(__("sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.footer-actions.{$notification}.notification.cancelled.body"))
                    ->send();

                $livewire->refreshFormData(['state']);
            })
            ->extraModalFooterActions(fn (Action $action): array => [
                $action
                    ->makeModalSubmitAction('Cancel', arguments: ['cancel' => true])
                    ->label(__('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.footer-actions.cancel.title'))
                    ->icon('heroicon-o-x-circle')
                    ->modalIcon('heroicon-s-x-circle')
                    ->color('primary'),
            ])
            ->modalCancelAction(fn (Action $action) => $action
                ->color('gray')
                ->label(__('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.footer-actions.close.title')))
            ->modalSubmitAction(
                fn (Action $action) => $action
                    ->label(__('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.footer-actions.send-and-cancel.title'))
                    ->icon('heroicon-o-envelope')
                    ->modalIcon('heroicon-s-envelope')
            )
            ->schema(
                function (Schema $schema, $record) {
                    return $schema->components([
                        Select::make('partners')
                            ->options(fn (): array => static::reachableRecipientOptions($record))
                            ->rule(static::reachableRecipientRule($record))
                            ->multiple()
                            ->default(static::defaultRecipientIds($record))
                            ->searchable()
                            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.form.fields.partner'))
                            ->preload(),
                        TextInput::make('subject')
                            ->default(fn () => __('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.form.fields.subject-default', [
                                'name' => $record->name,
                                'id'   => $record->id,
                            ]))
                            ->placeholder(__('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.form.fields.subject-placeholder'))
                            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.form.fields.subject'))
                            ->hiddenLabel(),
                        RichEditor::make('description')
                            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.form.fields.description'))
                            ->default(function () use ($record) {
                                return __('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.form.fields.description-default', [
                                    'partner_name' => $record?->partner?->name,
                                    'name'         => $record?->name,
                                ]);
                            })
                            ->hiddenLabel(),
                    ]);
                }
            )
            ->hidden(fn ($record) => ! in_array($record->state, [OrderState::DRAFT, OrderState::SENT, OrderState::SALE]))
            ->authorizeOrderUpdate();
    }

    /**
     * The workflow cancels the order in its own transaction and mails only after it is
     * committed. When the order ended up cancelled, only the e-mail failed, so say that and
     * return true; otherwise nothing changed, the error is shown as it is and false returned.
     */
    protected function notifyFailure(Order $record, Exception $exception): bool
    {
        if ($record->refresh()->state === OrderState::CANCEL) {
            Notification::make()
                ->warning()
                ->title(__('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.footer-actions.send-and-cancel.notification.email-failed.title'))
                ->body(__('sales::filament/clusters/orders/resources/quotation/actions/cancel-quotation.footer-actions.send-and-cancel.notification.email-failed.body', [
                    'reason' => $exception->getMessage(),
                ]))
                ->send();

            return true;
        }

        Notification::make()
            ->danger()
            ->body($exception->getMessage())
            ->send();

        return false;
    }
}

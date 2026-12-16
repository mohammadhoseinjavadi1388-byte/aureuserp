<?php

namespace Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions;

use Closure;
use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Arr;
use Webkul\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource;
use Webkul\Sale\Enums\AdvancedPayment;
use Webkul\Sale\Enums\InvoiceStatus;
use Webkul\Sale\Facades\SaleOrder as SalesFacade;
use Webkul\Sale\Filament\Clusters\Orders\Resources\OrderInvoiceResource;
use Webkul\Sale\Filament\Clusters\Orders\Resources\OrderResource;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource;
use Webkul\Sale\Models\Order;

class CreateInvoiceAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'orders.sales.create-invoice';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->color(function (Order $record): string {
                if ($record->invoice_status != InvoiceStatus::TO_INVOICE) {
                    return 'gray';
                }

                return 'primary';
            })
            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/create-invoice.title'))
            ->schema([
                Radio::make('advance_payment_method')
                    ->inline(false)
                    ->label(__('sales::filament/clusters/orders/resources/quotation/actions/create-invoice.form.fields.create-invoice'))
                    ->options(function () {
                        $options = AdvancedPayment::options();

                        return Arr::only($options, [
                            AdvancedPayment::DELIVERED->value,
                        ]);
                    })
                    ->default(AdvancedPayment::DELIVERED->value)
                    ->live(),
                Group::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('amount')
                            ->visible(fn (Get $get) => $get('advance_payment_method') == AdvancedPayment::PERCENTAGE->value)
                            ->rules('required', 'numeric')
                            ->default(0.00)
                            ->suffix('%'),
                        TextInput::make('amount')
                            ->visible(fn (Get $get) => $get('advance_payment_method') == AdvancedPayment::FIXED->value)
                            ->rules('required', 'numeric')
                            ->default(0.00)
                            ->prefix(fn ($record) => $record->currency->symbol),
                    ]),
            ])
            ->hidden(fn ($record) => $record->invoice_status != InvoiceStatus::TO_INVOICE)
            ->authorize(fn (): bool => InvoiceResource::canCreate())
            ->action(function (Order $record, $data, mixed $livewire) {
                if ($record->qty_to_invoice == 0) {
                    Notification::make()
                        ->title(__('sales::filament/clusters/orders/resources/quotation/actions/create-invoice.notification.no-invoiceable-lines.title'))
                        ->body(__('sales::filament/clusters/orders/resources/quotation/actions/create-invoice.notification.no-invoiceable-lines.body'))
                        ->warning()
                        ->send();

                    return;
                }

                try {
                    SalesFacade::createInvoice($record, $data);
                } catch (Exception $e) {
                    Notification::make()
                        ->danger()
                        ->body($e->getMessage())
                        ->send();

                    $this->halt(shouldRollBackDatabaseTransaction: true);

                    return;
                }

                $invoiceUrl = static::invoiceUrl($record, $livewire);

                Notification::make()
                    ->title(__('sales::filament/clusters/orders/resources/quotation/actions/create-invoice.notification.invoice-created.title'))
                    ->body(__('sales::filament/clusters/orders/resources/quotation/actions/create-invoice.notification.invoice-created.body'))
                    ->success()
                    ->actions($invoiceUrl ? [
                        Action::make('viewInvoice')
                            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/create-invoice.notification.invoice-created.view'))
                            ->url($invoiceUrl)
                            ->button(),
                    ] : [])
                    ->send();
            });
    }

    /**
     * Where the user can open the invoice just made: inside the order or quotation they are
     * on, or, when that view is closed to them, in the Invoices module.
     */
    protected static function invoiceUrl(Order $record, mixed $livewire): ?string
    {
        $invoice = $record->invoices()
            ->orderByDesc($record->invoices()->getRelated()->getQualifiedKeyName())
            ->first();

        if (! $invoice) {
            return null;
        }

        $resource = method_exists($livewire, 'getResource') ? $livewire::getResource() : null;

        $nestedResource = is_a($resource, OrderResource::class, true)
            ? OrderInvoiceResource::class
            : QuotationInvoiceResource::class;

        if ($nestedResource::canView($invoice)) {
            return $nestedResource::getUrl('view', ['sales_order' => $record, 'record' => $invoice]);
        }

        if (InvoiceResource::canView($invoice)) {
            return InvoiceResource::getUrl('view', ['record' => $invoice]);
        }

        return null;
    }
}

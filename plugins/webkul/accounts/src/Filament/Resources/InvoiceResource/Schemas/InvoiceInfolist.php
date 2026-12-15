<?php

namespace Webkul\Account\Filament\Resources\InvoiceResource\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Enums\MoveType;
use Webkul\Account\Livewire\InvoiceSummary;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\MoveLine;
use Webkul\Field\Filament\Infolists\Components\ProgressStepper as InfolistProgressStepper;
use Webkul\PluginManager\Package;
use Webkul\Product\Settings\ProductSettings;
use Webkul\Sale\Enums\OrderState;
use Webkul\Sale\Filament\Clusters\Orders\Resources\OrderResource;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource;
use Webkul\Sale\Models\Order;
use Webkul\Support\Filament\Infolists\Components\RepeatableEntry;
use Webkul\Support\Filament\Infolists\Components\Repeater\TableColumn as InfolistTableColumn;

class InvoiceInfolist
{
    public static function configure(Schema $schema, string $resource, array $customInfolistEntries = []): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                InfolistProgressStepper::make('state')
                    ->label(__('accounts::filament/resources/invoice.table.columns.state'))
                    ->hiddenLabel()
                    ->inline()
                    ->options(function ($record) {
                        $options = MoveState::options();

                        if ($record?->state !== MoveState::CANCEL) {
                            unset($options[MoveState::CANCEL->value]);
                        }

                        return $options;
                    })
                    ->default(MoveState::DRAFT->value)
                    ->columnSpan('full'),

                Section::make()
                    ->schema([
                        TextEntry::make('payment_state')
                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.payment-state'))
                            ->badge(),
                    ])
                    ->compact(),

                Section::make(__('accounts::filament/resources/invoice.infolist.section.general.title'))
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Grid::make()
                            ->schema([
                                TextEntry::make('name')
                                    ->placeholder('-')
                                    ->label(fn ($record): string => $record?->move_type === MoveType::OUT_REFUND
                                        ? __('accounts::filament/resources/credit-note.infolist.section.general.entries.customer-invoice')
                                        : __('accounts::filament/resources/invoice.infolist.section.general.entries.customer-invoice'))
                                    ->icon('heroicon-o-document')
                                    ->weight('bold')
                                    ->size(TextSize::Large),
                            ])
                            ->columns(2),

                        Grid::make()
                            ->schema([
                                Group::make()
                                    ->schema([
                                        TextEntry::make('partner.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.customer'))
                                            ->visible(fn ($record) => $record->partner_id !== null)
                                            ->icon('heroicon-o-user'),
                                        TextEntry::make('invoice_partner_display_name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.customer'))
                                            ->visible(fn ($record) => $record->partner_id === null)
                                            ->icon('heroicon-o-user'),
                                        TextEntry::make('invoice_origin')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.source-document'))
                                            ->icon('heroicon-o-document-arrow-up')
                                            ->url(fn (Move $record): ?string => static::sourceOrderUrl($record))
                                            ->visible(fn (Move $record): bool => filled($record->invoice_origin)),
                                        TextEntry::make('reversedEntry.name')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.original-invoice'))
                                            ->icon('heroicon-o-document')
                                            ->url(fn (Move $record): ?string => $record->reversedEntry
                                                ? static::viewUrl(Str::replaceLast('CreditNoteResource', 'InvoiceResource', $resource), $record->reversedEntry)
                                                : null)
                                            ->visible(fn (Move $record): bool => $record->move_type === MoveType::OUT_REFUND && $record->reversed_entry_id !== null),
                                        TextEntry::make('credit_notes')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.credit-notes'))
                                            ->icon('heroicon-o-receipt-refund')
                                            ->state(fn (Move $record): array => static::creditNotes($record)->pluck('name')->all())
                                            ->formatStateUsing(fn (Move $record, ?string $state): string => static::creditNoteLabel($record, $state))
                                            ->url(fn (Move $record, ?string $state): ?string => static::creditNoteUrl($resource, $record, $state))
                                            ->listWithLineBreaks()
                                            ->visible(fn (Move $record): bool => $record->move_type !== MoveType::OUT_REFUND && static::creditNotes($record)->isNotEmpty()),
                                    ]),

                                Group::make()
                                    ->schema([
                                        TextEntry::make('invoice_date')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.invoice-date'))
                                            ->icon('heroicon-o-calendar')
                                            ->date(),
                                        TextEntry::make('invoice_date_due')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.due-date'))
                                            ->icon('heroicon-o-clock')
                                            ->date(),
                                        TextEntry::make('invoicePaymentTerm.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.payment-term'))
                                            ->hidden(fn ($record) => $record->invoice_payment_term_id === null)
                                            ->icon('heroicon-o-calendar-days'),
                                        Grid::make()
                                            ->schema([
                                                TextEntry::make('journal.name')
                                                    ->placeholder('-')
                                                    ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.journal'))
                                                    ->icon('heroicon-o-book-open'),
                                                TextEntry::make('currency.display_name')
                                                    ->placeholder('-')
                                                    ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.currency'))
                                                    ->icon('heroicon-o-banknotes'),
                                            ]),
                                    ])
                                    ->columns(1),
                            ])
                            ->columns(2),
                    ]),

                Section::make(__('accounts::filament/resources/invoice.infolist.section.installments.title'))
                    ->icon('heroicon-o-calendar-days')
                    ->visible(fn (Move $record): bool => $record->state === MoveState::POSTED
                        && $record->invoice_payment_term_id !== null
                        && $record->paymentTermLines->count() > 1)
                    ->schema([
                        RepeatableEntry::make('paymentTermLines')
                            ->label(__('accounts::filament/resources/invoice.infolist.section.installments.title'))
                            ->hiddenLabel()
                            ->table([
                                InfolistTableColumn::make('date_maturity')
                                    ->label(__('accounts::filament/resources/invoice.infolist.section.installments.entries.due-date')),
                                InfolistTableColumn::make('amount_currency')
                                    ->label(__('accounts::filament/resources/invoice.infolist.section.installments.entries.amount')),
                            ])
                            ->schema([
                                TextEntry::make('date_maturity')
                                    ->label(__('accounts::filament/resources/invoice.infolist.section.installments.entries.due-date'))
                                    ->placeholder('-')
                                    ->date(),
                                TextEntry::make('amount_currency')
                                    ->label(__('accounts::filament/resources/invoice.infolist.section.installments.entries.amount'))
                                    ->state(fn (MoveLine $record): float => abs((float) $record->amount_currency))
                                    ->money(fn (MoveLine $record): ?string => $record->currency?->name),
                            ]),
                    ])
                    ->compact(),

                Tabs::make()
                    ->columnSpan('full')
                    ->tabs([
                        Tab::make(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.title'))
                            ->icon('heroicon-o-list-bullet')
                            ->schema([
                                RepeatableEntry::make('invoiceLines')
                                    ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.title'))
                                    ->hiddenLabel()
                                    ->columnManager()
                                    ->live()
                                    ->table([
                                        InfolistTableColumn::make('name')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.product')),
                                        InfolistTableColumn::make('quantity')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.quantity')),
                                        InfolistTableColumn::make('uom')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.unit'))
                                            ->visible(fn (ProductSettings $settings) => $settings->enable_uom),
                                        InfolistTableColumn::make('price_unit')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.unit-price')),
                                        InfolistTableColumn::make('discount')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.discount-percentage')),
                                        InfolistTableColumn::make('taxes')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.taxes')),
                                        InfolistTableColumn::make('price_subtotal')
                                            ->alignCenter()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.sub-total')),
                                    ])
                                    ->schema([
                                        TextEntry::make('name')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.product'))
                                            ->placeholder('-'),
                                        TextEntry::make('quantity')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.quantity'))
                                            ->placeholder('-')
                                            ->numeric(maxDecimalPlaces: 4),
                                        TextEntry::make('uom')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.unit'))
                                            ->placeholder('-')
                                            ->formatStateUsing(fn ($state) => $state['name'])
                                            ->visible(fn (ProductSettings $settings) => $settings->enable_uom),
                                        TextEntry::make('price_unit')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.unit-price'))
                                            ->placeholder('-')
                                            ->money(fn ($record) => $record->currency?->name),
                                        TextEntry::make('discount')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.discount-percentage'))
                                            ->placeholder('-')
                                            ->numeric(maxDecimalPlaces: 2)
                                            ->suffix('%'),
                                        TextEntry::make('taxes')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.taxes'))
                                            ->badge()
                                            ->state(function ($record): array {
                                                return $record->taxes->map(fn ($tax) => [
                                                    'name' => $tax->name,
                                                ])->toArray();
                                            })

                                            ->formatStateUsing(fn ($state) => $state['name'])
                                            ->placeholder('-')
                                            ->weight(FontWeight::Bold),
                                        TextEntry::make('price_subtotal')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.sub-total'))
                                            ->placeholder('-')
                                            ->money(fn ($record) => $record->currency?->name),
                                    ])->columns(5),

                                Livewire::make($resource::getSummaryComponent(), function ($record, $livewire) {
                                    $totals = static::summaryTotals($record);

                                    return [
                                        'currency'     => $record->currency,
                                        'subtotal'     => $totals['subtotal'],
                                        'totalTax'     => $totals['totalTax'],
                                        'amountTax'    => $totals['totalTax'],
                                        'grandTotal'   => $record->amount_total ?? 0,
                                        'rounding'     => $totals['rounding'],
                                        'canReconcile' => InvoiceSummary::canReconcileOn($record, $livewire),
                                    ];
                                }),
                            ]),

                        Tab::make(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.title'))
                            ->icon('heroicon-o-list-bullet')
                            ->schema([
                                RepeatableEntry::make('lines')
                                    ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.title'))
                                    ->hiddenLabel()
                                    ->columnManager()
                                    ->live()
                                    ->table([
                                        InfolistTableColumn::make('account')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.account')),
                                        InfolistTableColumn::make('partner')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.partner')),
                                        InfolistTableColumn::make('name')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.label')),
                                        InfolistTableColumn::make('currency')
                                            ->alignCenter()
                                            ->toggleable(isToggledHiddenByDefault: true)
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.currency')),
                                        InfolistTableColumn::make('date_maturity')
                                            ->alignCenter()
                                            ->toggleable(isToggledHiddenByDefault: true)
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.due-date')),
                                        InfolistTableColumn::make('taxes')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.taxes')),
                                        InfolistTableColumn::make('debit')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.debit')),
                                        InfolistTableColumn::make('credit')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.credit')),
                                    ])
                                    ->schema([
                                        TextEntry::make('account')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.account'))
                                            ->placeholder('-')
                                            ->formatStateUsing(fn ($state) => $state['name'] ?? '-'),
                                        TextEntry::make('partner')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.partner'))
                                            ->placeholder('-')
                                            ->formatStateUsing(fn ($state) => $state ? ($state['name'] ?? '-') : '-'),
                                        TextEntry::make('name')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.label'))
                                            ->placeholder('-'),
                                        TextEntry::make('currency')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.currency'))
                                            ->placeholder('-')
                                            ->state(fn (MoveLine $record): ?string => $record->currency?->display_name),
                                        TextEntry::make('date_maturity')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.due-date'))
                                            ->placeholder('-')
                                            ->date(),
                                        TextEntry::make('taxes')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.taxes'))
                                            ->badge()
                                            ->state(function ($record): array {
                                                return $record->taxes->map(fn ($tax) => [
                                                    'name' => $tax->name,
                                                ])->toArray();
                                            })
                                            ->formatStateUsing(fn ($state) => $state['name'] ?? '-')
                                            ->placeholder('-')
                                            ->weight(FontWeight::Bold),
                                        TextEntry::make('debit')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.debit'))
                                            ->placeholder('-')
                                            ->money(fn (MoveLine $record): ?string => static::companyCurrencyCode($record)),
                                        TextEntry::make('credit')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.credit'))
                                            ->placeholder('-')
                                            ->money(fn (MoveLine $record): ?string => static::companyCurrencyCode($record)),
                                    ])->columns(5),
                            ]),

                        Tab::make(__('accounts::filament/resources/invoice.infolist.tabs.other-information.title'))
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Fieldset::make(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.title'))
                                    ->schema([
                                        TextEntry::make('reference')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.entries.customer-reference')),
                                        TextEntry::make('invoiceUser.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.entries.sales-person')),
                                        TextEntry::make('partnerBank.account_number')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.entries.recipient-bank')),
                                        TextEntry::make('payment_reference')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.entries.payment-reference')),
                                        TextEntry::make('delivery_date')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.entries.delivery-date'))
                                            ->date(),
                                    ])
                                    ->columns(2),

                                Fieldset::make(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.title'))
                                    ->schema([
                                        TextEntry::make('company.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.company')),
                                        TextEntry::make('invoiceIncoterm.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.incoterm')),
                                        TextEntry::make('incoterm_location')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.incoterm-location')),
                                        TextEntry::make('fiscalPosition.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.fiscal-position')),
                                        TextEntry::make('cashRounding.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.cash-rounding')),
                                        TextEntry::make('paymentMethodLine.display_name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.payment-method')),
                                        IconEntry::make('auto_post')
                                            ->boolean()
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.auto-post')),
                                        IconEntry::make('checked')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.checked'))
                                            ->boolean(),
                                    ])
                                    ->columns(2),
                            ])
                            ->columns(2),

                        Tab::make(__('accounts::filament/resources/invoice.infolist.tabs.term-and-conditions.title'))
                            ->icon('heroicon-o-clipboard-document-list')
                            ->schema([
                                TextEntry::make('narration')
                                    ->html()
                                    ->label(__('accounts::filament/resources/invoice.infolist.tabs.term-and-conditions.title'))
                                    ->hiddenLabel(),
                            ]),
                    ]),

                Section::make()
                    ->schema($customInfolistEntries)
                    ->columns(2),
            ]);
    }

    /**
     * The rows of the totals block, so that untaxed + tax + rounding reads as the total.
     * A cash-rounding line already sits inside amount_tax (biggest-tax strategy) or
     * amount_untaxed (separate-line strategy), so it is taken out of that row and shown
     * once, in the sign of the document rather than as a raw debit or credit.
     *
     * @return array{subtotal: float, totalTax: float, rounding: float}
     */
    public static function summaryTotals(Move $record): array
    {
        $sign = (int) $record->direction_sign;

        $taxRounding = (float) $record->roundingLines->whereNotNull('tax_repartition_line_id')->sum('amount_currency');

        $lineRounding = (float) $record->roundingLines->whereNull('tax_repartition_line_id')->sum('amount_currency');

        return [
            'subtotal' => (float) ($record->amount_untaxed ?? 0) - $sign * $lineRounding,
            'totalTax' => (float) ($record->amount_tax ?? 0) - $sign * $taxRounding,
            'rounding' => $sign * ($taxRounding + $lineRounding),
        ];
    }

    /**
     * The credit notes posted or drafted against an invoice, oldest first. Kept for the
     * request, so the entry's visibility, state and links ask the database once.
     *
     * @return Collection<int, Move>
     */
    protected static function creditNotes(Move $record): Collection
    {
        return once(fn (): Collection => Move::query()
            ->where('reversed_entry_id', $record->getKey())
            ->where('move_type', MoveType::OUT_REFUND)
            ->orderBy('id')
            ->get(['id', 'name', 'move_type', 'state', 'reversed_entry_id']));
    }

    /**
     * A credit note's number with its state (draft, posted or cancelled), so a draft credit
     * note is not read as one that already reduced the invoice.
     */
    protected static function creditNoteLabel(Move $record, ?string $name): string
    {
        $state = static::creditNotes($record)->firstWhere('name', $name)?->state;

        if (! $state instanceof MoveState) {
            return (string) $name;
        }

        return __('accounts::filament/resources/invoice.infolist.section.general.entries.credit-note-with-state', [
            'name'  => (string) $name,
            'state' => $state->getLabel(),
        ]);
    }

    /**
     * Debit and credit are kept in the company's currency (balance = debit - credit), whatever
     * the document's own currency is, so they are formatted with the company currency.
     */
    public static function companyCurrencyCode(MoveLine $record): ?string
    {
        return $record->companyCurrency?->name
            ?? $record->move?->company?->currency?->name
            ?? $record->currency?->name;
    }

    /**
     * @param  class-string  $resource
     */
    protected static function creditNoteUrl(string $resource, Move $record, ?string $name): ?string
    {
        $creditNote = static::creditNotes($record)->firstWhere('name', $name);

        if (! $creditNote || ! method_exists($resource, 'getCreditNoteResource')) {
            return null;
        }

        return static::viewUrl($resource::getCreditNoteResource(), $creditNote);
    }

    /**
     * The sale order the invoice was made from, when the sales plugin is installed and the
     * user may open the order. Without it the source document is shown as plain text.
     */
    protected static function sourceOrderUrl(Move $record): ?string
    {
        if (blank($record->invoice_origin) || ! Package::isPluginInstalled('sales') || ! class_exists(Order::class)) {
            return null;
        }

        $order = Order::query()
            ->whereHas('accountMoves', fn (Builder $query): Builder => $query->whereKey($record->getKey()))
            ->first();

        if (! $order) {
            return null;
        }

        return static::viewUrl($order->state === OrderState::SALE ? OrderResource::class : QuotationResource::class, $order);
    }

    /**
     * The view page of a record in a resource, or null when the resource is not part of
     * this panel or the user may not open the record.
     *
     * @param  class-string  $resource
     */
    protected static function viewUrl(string $resource, Model $record): ?string
    {
        if (! class_exists($resource)) {
            return null;
        }

        try {
            return $resource::canView($record) ? $resource::getUrl('view', ['record' => $record]) : null;
        } catch (Throwable) {
            return null;
        }
    }
}

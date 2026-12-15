<?php

namespace Webkul\Account\Filament\Resources\TaxResource\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Webkul\Account\Enums\AmountType;
use Webkul\Account\Enums\RepartitionType;
use Webkul\Account\Filament\Resources\TaxResource;
use Webkul\Account\Models\Tax;
use Webkul\Account\Models\TaxPartition;
use Webkul\Support\Filament\Infolists\Components\RepeatableEntry;
use Webkul\Support\Filament\Infolists\Components\Repeater\TableColumn as InfolistTableColumn;

class TaxInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 3])
                    ->schema([
                        Group::make()
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextEntry::make('name')
                                            ->icon('heroicon-o-document-text')
                                            ->label(__('accounts::filament/resources/tax.infolist.sections.entries.name'))
                                            ->placeholder('—'),
                                        TextEntry::make('type_tax_use')
                                            ->icon('heroicon-o-calculator')
                                            ->label(__('accounts::filament/resources/tax.infolist.sections.entries.tax-type'))
                                            ->placeholder('—'),
                                        TextEntry::make('amount_type')
                                            ->icon('heroicon-o-calculator')
                                            ->label(__('accounts::filament/resources/tax.infolist.sections.entries.tax-computation'))
                                            ->placeholder('—'),
                                        TextEntry::make('tax_scope')
                                            ->icon('heroicon-o-globe-alt')
                                            ->label(__('accounts::filament/resources/tax.infolist.sections.entries.tax-scope'))
                                            ->placeholder('—'),
                                        TextEntry::make('amount')
                                            ->icon(fn (Tax $record): string => $record->amount_type === AmountType::FIXED
                                                ? 'heroicon-o-banknotes'
                                                : 'heroicon-o-receipt-percent')
                                            ->label(__('accounts::filament/resources/tax.infolist.sections.entries.amount'))
                                            ->formatStateUsing(fn (mixed $state): string => static::formatTrimmedNumber($state))
                                            ->suffix(fn (Tax $record): ?string => $record->amount_type === AmountType::FIXED
                                                ? current_company()?->currency?->symbol
                                                : '%')
                                            ->visible(fn (Tax $record): bool => TaxResource::usesAmount($record->amount_type))
                                            ->placeholder('—'),
                                        TextEntry::make('formula')
                                            ->icon('heroicon-o-variable')
                                            ->label(__('accounts::filament/resources/tax.infolist.sections.entries.formula'))
                                            ->visible(fn (Tax $record): bool => $record->amount_type === AmountType::CODE)
                                            ->placeholder('—'),
                                        TextEntry::make('childrenTaxes.name')
                                            ->icon('heroicon-o-rectangle-stack')
                                            ->label(__('accounts::filament/resources/tax.infolist.sections.entries.children-taxes'))
                                            ->badge()
                                            ->visible(fn (Tax $record): bool => $record->amount_type === AmountType::GROUP)
                                            ->placeholder('—'),
                                        IconEntry::make('is_active')
                                            ->boolean()
                                            ->label(__('accounts::filament/resources/tax.infolist.sections.entries.status')),
                                    ])->columns(2),
                                Section::make(__('accounts::filament/resources/tax.form.tabs.repartition-lines.sections.distribution.title'))
                                    ->description(__('accounts::filament/resources/tax.form.tabs.repartition-lines.sections.distribution.description'))
                                    ->schema([
                                        static::repartitionLinesEntry(
                                            'invoiceRepartitionLines',
                                            __('accounts::filament/resources/tax.form.sections.repeater.invoice-repartition-lines.label'),
                                        ),
                                        static::repartitionLinesEntry(
                                            'refundRepartitionLines',
                                            __('accounts::filament/resources/tax.form.sections.repeater.refund-repartition-lines.label'),
                                        ),
                                    ]),
                                Section::make()
                                    ->schema([
                                        TextEntry::make('description')
                                            ->label(__('accounts::filament/resources/tax.infolist.sections.field-set.description-and-legal-notes.entries.description'))
                                            ->markdown()
                                            ->placeholder('—')
                                            ->columnSpanFull(),
                                        TextEntry::make('invoice_legal_notes')
                                            ->label(__('accounts::filament/resources/tax.infolist.sections.field-set.description-and-legal-notes.entries.legal-notes'))
                                            ->markdown()
                                            ->placeholder('—')
                                            ->columnSpanFull(),
                                    ]),
                            ])->columnSpan(2),
                        Group::make([
                            Section::make()
                                ->schema([
                                    TextEntry::make('invoice_label')
                                        ->label(__('accounts::filament/resources/tax.infolist.sections.field-set.advanced-options.entries.invoice-label'))
                                        ->placeholder('—'),
                                    TextEntry::make('taxGroup.name')
                                        ->label(__('accounts::filament/resources/tax.infolist.sections.field-set.advanced-options.entries.tax-group'))
                                        ->placeholder('—'),
                                    TextEntry::make('country.name')
                                        ->label(__('accounts::filament/resources/tax.infolist.sections.field-set.advanced-options.entries.country'))
                                        ->placeholder('—'),
                                    TextEntry::make('price_include_override')
                                        ->label(__('accounts::filament/resources/tax.infolist.sections.field-set.advanced-options.entries.include-in-price')),
                                    IconEntry::make('include_base_amount')
                                        ->boolean()
                                        ->label(__('accounts::filament/resources/tax.infolist.sections.field-set.advanced-options.entries.include-base-amount')),
                                    IconEntry::make('is_base_affected')
                                        ->boolean()
                                        ->label(__('accounts::filament/resources/tax.infolist.sections.field-set.advanced-options.entries.is-base-affected')),
                                ]),
                        ])->columnSpan(1),
                    ]),
            ])->columns(1);
    }

    /**
     * One table of distribution lines (base and tax rows) for invoices or refunds.
     */
    protected static function repartitionLinesEntry(string $relationship, string $label): RepeatableEntry
    {
        return RepeatableEntry::make($relationship)
            ->label($label)
            ->table([
                InfolistTableColumn::make('repartition_type')
                    ->label(__('accounts::filament/resources/tax.form.sections.repeater.fields.type')),
                InfolistTableColumn::make('factor_percent')
                    ->alignCenter()
                    ->label(__('accounts::filament/resources/tax.form.sections.repeater.fields.factor-percent')),
                InfolistTableColumn::make('account')
                    ->label(__('accounts::filament/resources/tax.form.sections.repeater.fields.account')),
            ])
            ->schema([
                TextEntry::make('repartition_type')
                    ->label(__('accounts::filament/resources/tax.form.sections.repeater.fields.type'))
                    ->placeholder('—'),
                TextEntry::make('factor_percent')
                    ->label(__('accounts::filament/resources/tax.form.sections.repeater.fields.factor-percent'))
                    ->state(fn (TaxPartition $record): mixed => $record->repartition_type === RepartitionType::BASE
                        ? null
                        : $record->factor_percent)
                    ->formatStateUsing(fn (mixed $state): string => static::formatTrimmedNumber($state).'%')
                    ->placeholder('—'),
                TextEntry::make('account')
                    ->label(__('accounts::filament/resources/tax.form.sections.repeater.fields.account'))
                    ->state(fn (TaxPartition $record): ?string => $record->account
                        ? trim($record->account->code.' '.$record->account->name)
                        : null)
                    ->placeholder('—'),
            ])
            ->placeholder('—')
            ->columnSpanFull();
    }

    /**
     * A stored decimal such as 10.0000 shown as 10, and 9.5000 as 9.5.
     */
    public static function formatTrimmedNumber(mixed $state): string
    {
        if ($state === null || $state === '') {
            return '';
        }

        $formatted = rtrim(rtrim(number_format((float) $state, 4, '.', ''), '0'), '.');

        return $formatted === '-0' ? '0' : $formatted;
    }
}

<?php

namespace Webkul\Account\Filament\Resources\PaymentTermResource\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Webkul\Account\Enums\DelayType;
use Webkul\Account\Enums\DueTermValue;
use Webkul\Account\Models\PaymentDueTerm;
use Webkul\Account\Models\PaymentTerm;
use Webkul\Support\Filament\Infolists\Components\RepeatableEntry;
use Webkul\Support\Filament\Infolists\Components\Repeater\TableColumn as InfolistTableColumn;

class PaymentTermInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Grid::make(['default' => 3])
                            ->schema([
                                TextEntry::make('name')
                                    ->label(__('accounts::filament/resources/payment-term.infolist.sections.entries.payment-term'))
                                    ->icon('heroicon-o-briefcase')
                                    ->placeholder('—'),
                                IconEntry::make('early_discount')
                                    ->hidden()
                                    ->label(__('accounts::filament/resources/payment-term.infolist.sections.entries.early-discount'))
                                    ->boolean(),
                                Group::make()
                                    ->visible(fn (Get $get) => $get('early_discount'))
                                    ->schema([
                                        TextEntry::make('discount_percentage')
                                            ->suffix('%')
                                            ->label(__('accounts::filament/resources/payment-term.infolist.sections.entries.discount-percentage'))
                                            ->placeholder('—'),

                                        TextEntry::make('discount_days')
                                            ->label(__('accounts::filament/resources/payment-term.infolist.sections.entries.discount-days-prefix'))
                                            ->suffix(__('accounts::filament/resources/payment-term.infolist.sections.entries.discount-days-suffix'))
                                            ->placeholder('—'),
                                    ])->columns(2),
                                TextEntry::make('early_pay_discount')
                                    ->visible(fn (Get $get) => $get('early_discount'))
                                    ->label(__('accounts::filament/resources/payment-term.infolist.sections.entries.reduced-tax'))
                                    ->placeholder('—'),
                                TextEntry::make('note')
                                    ->label(__('accounts::filament/resources/payment-term.infolist.sections.entries.note'))
                                    ->columnSpanFull()
                                    ->formatStateUsing(fn ($state) => new HtmlString(str($state)->sanitizeHtml()))
                                    ->placeholder('—'),
                            ]),
                    ]),
                Tabs::make()
                    ->tabs([
                        Tab::make(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.title'))
                            ->icon('heroicon-o-list-bullet')
                            ->schema([
                                RepeatableEntry::make('dueTerms')
                                    ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.title'))
                                    ->hiddenLabel()
                                    ->live()
                                    ->table([
                                        InfolistTableColumn::make('value')
                                            ->alignCenter()
                                            ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.repeater.due-terms.entries.value')),

                                        InfolistTableColumn::make('value_amount')
                                            ->alignCenter()
                                            ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.repeater.due-terms.entries.due')),

                                        InfolistTableColumn::make('delay_type')
                                            ->alignCenter()
                                            ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.repeater.due-terms.entries.delay-type')),

                                        InfolistTableColumn::make('days_next_month')
                                            ->alignCenter()
                                            ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.repeater.due-terms.entries.days-on-the-next-month')),

                                        InfolistTableColumn::make('nb_days')
                                            ->alignCenter()
                                            ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.repeater.due-terms.entries.days')),
                                    ])
                                    ->schema([
                                        TextEntry::make('value')
                                            ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.repeater.due-terms.entries.value'))
                                            ->placeholder('-')
                                            ->formatStateUsing(fn ($state) => DueTermValue::options()[$state] ?? $state),

                                        TextEntry::make('value_amount')
                                            ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.repeater.due-terms.entries.due'))
                                            ->placeholder('-')
                                            ->formatStateUsing(fn ($state, PaymentDueTerm $record): string => PaymentTermForm::isFixedAmountLine($record->value)
                                                ? money((float) $state, current_company()?->currency?->name)
                                                : rtrim(rtrim(number_format((float) $state, 4, '.', ''), '0'), '.').'%'),

                                        TextEntry::make('delay_type')
                                            ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.repeater.due-terms.entries.delay-type'))
                                            ->placeholder('-')
                                            ->formatStateUsing(fn ($state) => DelayType::options()[$state] ?? $state),

                                        TextEntry::make('days_next_month')
                                            ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.repeater.due-terms.entries.days-on-the-next-month'))
                                            ->placeholder('-'),

                                        TextEntry::make('nb_days')
                                            ->label(__('accounts::filament/resources/payment-term.infolist.tabs.due-terms.repeater.due-terms.entries.days'))
                                            ->placeholder('-'),
                                    ]),
                                TextEntry::make('payment_term_preview')
                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.preview.label'))
                                    ->state(fn (PaymentTerm $record): HtmlString => PaymentTermForm::renderPreview(
                                        $record->dueTerms
                                            ->map(fn (PaymentDueTerm $dueTerm): array => $dueTerm->only(['value', 'value_amount', 'delay_type', 'days_next_month', 'nb_days']))
                                            ->all()
                                    )),
                            ]),
                    ]),
            ])->columns(1);
    }
}

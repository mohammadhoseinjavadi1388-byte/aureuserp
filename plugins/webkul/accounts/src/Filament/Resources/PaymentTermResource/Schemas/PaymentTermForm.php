<?php

namespace Webkul\Account\Filament\Resources\PaymentTermResource\Schemas;

use App\Support\JalaliDate;
use Carbon\Carbon;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
use Webkul\Account\Enums\EarlyPayDiscount;
use Webkul\Account\Models\PaymentTerm;
use Webkul\Support\Filament\Forms\Components\Repeater;
use Webkul\Support\Filament\Forms\Components\Repeater\TableColumn;

class PaymentTermForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Grid::make()
                            ->schema([
                                TextInput::make('name')
                                    ->required()
                                    ->label(__('accounts::filament/resources/payment-term.form.sections.fields.payment-term'))
                                    ->maxLength(255)
                                    ->extraInputAttributes(['style' => 'font-size: 1.25rem;height: 2.5rem;'])
                                    ->columnSpan(1),
                                Select::make('company_id')
                                    ->label(__('accounts::filament/resources/payment-term.form.sections.fields.company'))
                                    ->relationship('company', 'name')
                                    ->placeholder(__('accounts::filament/resources/payment-term.form.sections.fields.company-placeholder'))
                                    ->searchable()
                                    ->preload()
                                    ->default(current_company_id())
                                    ->columnSpan(1),
                            ])->columns(2),
                        Group::make()
                            ->hidden()
                            ->schema([
                                Toggle::make('early_discount')
                                    ->live()
                                    ->inline(false)
                                    ->label(__('accounts::filament/resources/payment-term.form.sections.fields.early-discount')),
                            ])->columns(2),
                        Group::make()
                            ->visible(fn (Get $get) => $get('early_discount'))
                            ->schema([
                                TextInput::make('discount_percentage')
                                    ->required()
                                    ->numeric()
                                    ->maxValue(100)
                                    ->minValue(0)
                                    ->suffix(__('%'))
                                    ->label(__('accounts::filament/resources/payment-term.form.sections.fields.discount-percentage'))
                                    ->hiddenLabel(),
                                TextInput::make('discount_days')
                                    ->required()
                                    ->integer()
                                    ->minValue(0)
                                    ->prefix(__('accounts::filament/resources/payment-term.form.sections.fields.discount-days-prefix'))
                                    ->suffix(__('accounts::filament/resources/payment-term.form.sections.fields.discount-days-suffix'))
                                    ->label(__('accounts::filament/resources/payment-term.form.sections.fields.discount-days'))
                                    ->hiddenLabel(),
                            ])->columns(4),
                        Group::make()
                            ->visible(fn (Get $get) => $get('early_discount'))
                            ->schema([
                                Select::make('early_pay_discount')
                                    ->label(__('accounts::filament/resources/payment-term.form.sections.fields.reduced-tax'))
                                    ->options(EarlyPayDiscount::class)
                                    ->default(EarlyPayDiscount::INCLUDED->value),
                            ])->columns(2),
                        RichEditor::make('note')
                            ->label(__('accounts::filament/resources/payment-term.form.sections.fields.note')),
                    ]),
                Tabs::make()
                    ->schema([
                        Tab::make(__('accounts::filament/resources/payment-term.form.tabs.due-terms.title'))
                            ->icon('heroicon-o-list-bullet')
                            ->schema([
                                Group::make()
                                    ->schema([
                                        // LEFT COLUMN: Repeater
                                        Repeater::make('dueTerms')
                                            ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.title'))
                                            ->hiddenLabel()
                                            ->relationship('dueTerms')
                                            ->compact()
                                            ->reactive()
                                            ->default([PaymentTerm::defaultDueTermAttributes()])
                                            ->addActionLabel(__('Add Due Term'))
                                            ->table([
                                                TableColumn::make('value')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.repeater.due-terms.fields.value'))
                                                    ->resizable(),
                                                TableColumn::make('value_amount')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.repeater.due-terms.fields.due'))
                                                    ->resizable(),
                                                TableColumn::make('delay_type')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.repeater.due-terms.fields.delay-type'))
                                                    ->resizable(),
                                                TableColumn::make('days_next_month')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.repeater.due-terms.fields.days-on-the-next-month'))
                                                    ->toggleable(isToggledHiddenByDefault: true)
                                                    ->resizable(),
                                                TableColumn::make('nb_days')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.repeater.due-terms.fields.days'))
                                                    ->resizable(maxWidth: 80),
                                            ])
                                            ->schema([
                                                Select::make('value')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.repeater.due-terms.fields.value'))
                                                    ->options(DueTermValue::class)
                                                    ->default(DueTermValue::PERCENT->value)
                                                    ->selectablePlaceholder(false)
                                                    ->wrapOptionLabels(false)
                                                    ->native(false)
                                                    ->live()
                                                    ->required(),

                                                TextInput::make('value_amount')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.repeater.due-terms.fields.due'))
                                                    ->numeric()
                                                    ->required()
                                                    ->default(0)
                                                    ->minValue(0)
                                                    ->maxValue(fn (Get $get): ?int => static::isFixedAmountLine($get('value')) ? null : 100)
                                                    ->suffix(fn (Get $get): ?string => static::isFixedAmountLine($get('value')) ? current_company()?->currency?->symbol : '%'),

                                                Select::make('delay_type')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.repeater.due-terms.fields.delay-type'))
                                                    ->options(DelayType::class)
                                                    ->default(DelayType::DAYS_AFTER->value)
                                                    ->selectablePlaceholder(false)
                                                    ->wrapOptionLabels(false)
                                                    ->native(false)
                                                    ->required(),

                                                TextInput::make('days_next_month')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.repeater.due-terms.fields.days-on-the-next-month'))
                                                    ->default(10)
                                                    ->numeric(),

                                                TextInput::make('nb_days')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.repeater.due-terms.fields.days'))
                                                    ->default(0)
                                                    ->numeric(),
                                            ])->columnSpan(1), // LEFT COLUMN

                                        // RIGHT COLUMN: Preview & toggle
                                        Group::make()
                                            ->schema([
                                                TextEntry::make('payment_term_preview')
                                                    ->label(__('accounts::filament/resources/payment-term.form.tabs.due-terms.preview.label'))
                                                    ->state(fn (Get $get): HtmlString => static::renderPreview($get('dueTerms') ?? [])),
                                            ])->columnSpan(1), // RIGHT COLUMN
                                    ])
                                    ->columns(2),
                            ]),
                    ]),
            ])->columns(1);
    }

    public static function isFixedAmountLine(mixed $value): bool
    {
        $value = $value instanceof DueTermValue ? $value->value : $value;

        return $value === DueTermValue::FIXED->value;
    }

    /**
     * Show what the due-term rows do to a sample invoice, using the schedule an
     * invoice uses, and warn when the percentage lines do not total 100% or when
     * the earlier lines already exceed the total.
     *
     * @param  array<int|string, array<string, mixed>>  $dueTerms
     */
    public static function renderPreview(array $dueTerms): HtmlString
    {
        $total = static::previewSampleTotal($dueTerms);

        $start = Carbon::now();

        $company = current_company();

        $currencyName = $company?->currency?->name;

        $formatDate = fn (Carbon $date): string => JalaliDate::isActive()
            ? JalaliDate::format($date, 'Y/m/d')
            : $date->format('Y/m/d');

        $html = '<div style="margin-block-end:0.75rem;font-size:0.875rem;color:var(--bridge-tx-low);">'
            .__('accounts::filament/resources/payment-term.form.tabs.due-terms.preview.example', ['amount' => e(money($total, $currencyName)), 'date' => e($formatDate($start))])
            .'</div>';

        if (empty($dueTerms) || ! $company?->currency) {
            return new HtmlString($html.'<div class="rounded-md bg-gray-100 p-4 text-gray-800 dark:bg-gray-800 dark:text-white">'.e(__('No due terms defined to preview')).'</div>');
        }

        $percentTotal = collect($dueTerms)
            ->reject(fn (array $row): bool => static::isFixedAmountLine($row['value'] ?? null))
            ->sum(fn (array $row): float => (float) ($row['value_amount'] ?? 0));

        $html .= '<div class="rounded-md bg-gray-100 p-4 text-gray-800 dark:bg-gray-800 dark:text-white">';

        $html .= '<div style="margin-block-end:0.5rem;font-weight:600;">'.e(__('accounts::filament/resources/payment-term.form.tabs.due-terms.preview.title')).'</div>';

        $exceedsTotal = false;

        foreach (PaymentTerm::previewInstallments($dueTerms, $total, $start, $company) as $index => $installment) {
            $exceedsTotal = $exceedsTotal || $installment['company_amount'] < 0;

            $html .= '<div style="margin-block-end:0.5rem;"><strong>'.($index + 1).'#</strong> '
                .__('accounts::filament/resources/payment-term.form.tabs.due-terms.preview.installment', [
                    'amount' => '<strong>'.e(money(max(0.0, (float) $installment['company_amount']), $currencyName)).'</strong>',
                    'date'   => e($formatDate($installment['date'])),
                ])
                .'</div>';
        }

        if ($exceedsTotal) {
            $html .= '<div role="alert" class="text-warning-700 dark:text-warning-400" style="margin-block-start:0.5rem;font-weight:600;">'
                .e(__('accounts::filament/resources/payment-term.form.tabs.due-terms.preview.exceeds-total-warning'))
                .'</div>';
        }

        if (abs($percentTotal - 100) > 0.0001) {
            $html .= '<div role="alert" class="text-warning-700 dark:text-warning-400" style="margin-block-start:0.5rem;font-weight:600;">'
                .e(__('accounts::filament/resources/payment-term.form.tabs.due-terms.preview.percent-total-warning', ['total' => rtrim(rtrim(number_format($percentTotal, 4, '.', ''), '0'), '.')]))
                .'</div>';
        }

        return new HtmlString($html.'</div>');
    }

    /**
     * The sample invoice total of the preview: 1,000,000, or twice the fixed-amount lines
     * when they are larger, so a term with fixed instalments still shows a sensible split.
     *
     * @param  array<int|string, array<string, mixed>>  $dueTerms
     */
    public static function previewSampleTotal(array $dueTerms): float
    {
        $fixedTotal = collect($dueTerms)
            ->filter(fn (array $row): bool => static::isFixedAmountLine($row['value'] ?? null))
            ->sum(fn (array $row): float => abs((float) ($row['value_amount'] ?? 0)));

        return max(1000000.0, 2 * $fixedTotal);
    }
}

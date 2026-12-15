<?php

namespace Webkul\Crm\Filament\Clusters\Reporting\Resources\ForecastResource\Pages;

use App\Support\JalaliDate;
use App\Support\PeriodLabel;
use App\Support\PersianMoney;
use Carbon\CarbonInterface;
use Filament\Notifications\Notification;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Webkul\Crm\Enums\ViewLayout;
use Webkul\Crm\Filament\Clusters\Reporting\Resources\ForecastResource;
use Webkul\Crm\Filament\Clusters\Sales\Resources\OpportunityResource;
use Webkul\Crm\Filament\Clusters\Sales\Resources\OpportunityResource\Tables\OpportunitiesTable;
use Webkul\Crm\Filament\Concerns\HasCRMKanbanBoard;
use Webkul\Crm\Filament\Concerns\HasKanbanLayout;
use Webkul\Crm\Filament\Concerns\KeepsKanbanMoves;
use Webkul\Crm\Filament\Concerns\ManagesOpportunityKanbanCards;
use Webkul\Crm\Filament\Support\Reports\Dimension;
use Webkul\Crm\Filament\Support\Reports\Pages\ReportPage;
use Webkul\Crm\Filament\Support\Reports\Report;
use Webkul\Crm\Filament\Support\Reports\Sql;
use Webkul\Crm\Models\Lead;
use Wezlo\FilamentKanban\KanbanBoard;
use Wezlo\FilamentKanban\KanbanColumn;

class ListForecast extends ReportPage
{
    use HasCRMKanbanBoard, HasKanbanLayout, KeepsKanbanMoves, ManagesOpportunityKanbanCards {
        HasKanbanLayout::content insteadof HasCRMKanbanBoard;
        HasKanbanLayout::getKanbanQuery insteadof HasCRMKanbanBoard;
    }

    protected static string $resource = ForecastResource::class;

    protected const NONE_COLUMN = 'none';

    protected const UPCOMING_MONTHS = 3;

    /**
     * The Jalali months the board knows, keyed by the Gregorian date each one starts on, kept
     * for the current request only.
     *
     * @var array<string, array{start: CarbonInterface, end: CarbonInterface, label: string}>|null
     */
    protected ?array $jalaliMonths = null;

    public function table(Table $table): Table
    {
        return $this->isViewLayout(ViewLayout::KANBAN)
            ? $this->configureKanbanLayoutTable(OpportunitiesTable::configure($table))
            : parent::table($table);
    }

    protected function modifyKanbanQuery(Builder $query): Builder
    {
        $query
            ->with(static::KANBAN_CARD_RELATIONS)
            ->withGlobalScope(SoftDeletingScope::class, new SoftDeletingScope)
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('crm_leads.expected_closing_date')
                ->orWhereDate('crm_leads.expected_closing_date', '>=', static::firstBoardDay()));

        return $this->ignoreKanbanActivityFilter ? $query : $this->applyKanbanActivityFilter($query);
    }

    public function kanban(KanbanBoard $kanban): KanbanBoard
    {
        $currency = Report::getCurrencyCode();

        return $kanban
            ->recordUrl(fn (Lead $record): string => OpportunityResource::getUrl('view', ['record' => $record]))
            ->columnSummary(function (Collection $records) use ($currency): ?string {
                $total = (float) $records->sum(fn (Lead $record): float => (float) $record->expected_revenue * (float) $record->probability / 100);

                return $total > 0 ? (PersianMoney::isActive() ? PersianMoney::format($total, $currency) : Number::currency($total, $currency)) : null;
            })
            ->emptyState(
                __('crm::filament/clusters/reporting/resources/forecast.kanban.empty-state.heading'),
                __('crm::filament/clusters/reporting/resources/forecast.kanban.empty-state.description'),
                'heroicon-o-arrow-trending-up',
            )
            ->columnWidth('300px')
            ->boardView('crm::filament.kanban.board');
    }

    public function getKanbanColumns(): array
    {
        $query = $this->getKanbanQuery($this->getKanbanBoard());

        $records = (clone $query)->orderBy('crm_leads.expected_closing_date')->orderByDesc('crm_leads.expected_revenue')->get();

        $months = static::upcomingMonths();

        foreach ($records as $record) {
            if ($record->expected_closing_date) {
                $months[static::monthKey($record->expected_closing_date)] ??= static::monthLabel($record->expected_closing_date);
            }
        }

        ksort($months);

        $currentMonth = static::monthKey(today());

        $columns = collect([self::NONE_COLUMN => Dimension::getNoneLabel()] + $months)
            ->map(function (string $label, string $month) use ($records, $currentMonth): KanbanColumn {
                $column = new KanbanColumn(
                    value: $month,
                    label: $label,
                    color: $month === $currentMonth ? 'primary' : 'gray',
                );

                $column->records = $records
                    ->filter(fn (Lead $record): bool => static::monthKey($record->expected_closing_date) === $month)
                    ->values();

                $column->count = $column->records->count();

                return $column;
            });

        return $columns->values()->all();
    }

    protected function kanbanColumnKeyExpression(): string
    {
        if (! JalaliDate::isActive()) {
            return Sql::month('crm_leads.expected_closing_date');
        }

        $branches = collect($this->jalaliBoardMonths())
            ->map(fn (array $month, string $key): string => sprintf(
                "WHEN crm_leads.expected_closing_date >= '%s' AND crm_leads.expected_closing_date < '%s' THEN '%s'",
                $month['start']->toDateString(),
                $month['end']->toDateString(),
                $key,
            ))
            ->implode(' ');

        return "(CASE {$branches} ELSE NULL END)";
    }

    /**
     * The first day the board shows: the first day of this Jalali month in Persian, of this
     * Gregorian month otherwise.
     */
    protected static function firstBoardDay(): CarbonInterface
    {
        return JalaliDate::isActive()
            ? static::jalaliMonthOf(today())['start']
            : today()->startOfMonth();
    }

    /**
     * The Jalali month a date falls in.
     *
     * @return array{start: CarbonInterface, end: CarbonInterface, label: string} the end is exclusive
     */
    protected static function jalaliMonthOf(CarbonInterface $date): array
    {
        return PeriodLabel::months($date, $date, 'F Y', translated: true)[0];
    }

    /**
     * The column of a closing date. In Persian a column is one Jalali month, keyed by the
     * Gregorian date it starts on («2026-11-22» for Azar 1405); otherwise a Gregorian month
     * keyed «Y-m».
     */
    protected static function monthKey(?CarbonInterface $date): string
    {
        if (! $date) {
            return self::NONE_COLUMN;
        }

        return JalaliDate::isActive()
            ? static::jalaliMonthOf($date)['start']->toDateString()
            : $date->format('Y-m');
    }

    protected static function monthLabel(CarbonInterface $date): string
    {
        return JalaliDate::isActive()
            ? static::jalaliMonthOf($date)['label']
            : Dimension::monthLabel($date->format('Y-m'));
    }

    /**
     * This month and the upcoming ones, which the board always shows.
     *
     * @return array<string, string> labels keyed by column
     */
    protected static function upcomingMonths(): array
    {
        $months = [];
        $cursor = static::firstBoardDay();

        for ($offset = 0; $offset <= self::UPCOMING_MONTHS; $offset++) {
            $months[static::monthKey($cursor)] = static::monthLabel($cursor);

            $cursor = JalaliDate::isActive()
                ? static::jalaliMonthOf($cursor)['end']
                : $cursor->copy()->addMonthNoOverflow();
        }

        return $months;
    }

    /**
     * The first and the exclusive last day of the month a column stands for, or null when the
     * value is not a column of the board.
     *
     * @return array{start: CarbonInterface, end: CarbonInterface}|null
     */
    protected static function monthOfColumn(string $value): ?array
    {
        if (! JalaliDate::isActive()) {
            if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
                return null;
            }

            $start = Carbon::createFromFormat('!Y-m', $value);

            return ['start' => $start, 'end' => $start->copy()->addMonthNoOverflow()];
        }

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        $month = static::jalaliMonthOf(Carbon::createFromFormat('!Y-m-d', $value));

        return $month['start']->toDateString() === $value ? $month : null;
    }

    /**
     * The Jalali months that hold a closing date from this month on, together with the
     * upcoming months, so every column of the board has its range in the column expression.
     *
     * @return array<string, array{start: CarbonInterface, end: CarbonInterface, label: string}>
     */
    protected function jalaliBoardMonths(): array
    {
        if ($this->jalaliMonths !== null) {
            return $this->jalaliMonths;
        }

        $months = [];

        foreach (array_keys(static::upcomingMonths()) as $key) {
            $months[$key] = static::jalaliMonthOf(Carbon::parse($key));
        }

        Lead::withoutGlobalScopes()
            ->whereDate('expected_closing_date', '>=', static::firstBoardDay())
            ->distinct()
            ->pluck('expected_closing_date')
            ->each(function (mixed $date) use (&$months): void {
                $month = static::jalaliMonthOf(Carbon::parse($date));

                $months[$month['start']->toDateString()] ??= $month;
            });

        ksort($months);

        return $this->jalaliMonths = $months;
    }

    public function moveRecord(string $recordId, string $newColumnValue, array $orderedIds): void
    {
        $record = ForecastResource::getEloquentQuery()->withoutTrashed()->find($recordId);

        if (! $record
            || ! OpportunityResource::canEdit($record)) {
            Notification::make()
                ->danger()
                ->title(__('crm::filament/clusters/reporting/resources/forecast.kanban.notifications.unauthorized'))
                ->send();

            return;
        }

        $month = $newColumnValue === self::NONE_COLUMN ? null : static::monthOfColumn($newColumnValue);

        if ($newColumnValue !== self::NONE_COLUMN && ! $month) {
            return;
        }

        $from = static::monthKey($record->expected_closing_date);

        $record->expected_closing_date = $month ? $month['end']->copy()->subDay()->toDateString() : null;

        $record->save();

        Notification::make()
            ->success()
            ->title(__('crm::filament/clusters/reporting/resources/forecast.kanban.notifications.moved'))
            ->send();

        $this->keepKanbanMove($recordId, $from, $newColumnValue, $orderedIds);
    }
}

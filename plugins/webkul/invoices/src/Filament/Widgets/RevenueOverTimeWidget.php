<?php

namespace Webkul\Invoice\Filament\Widgets;

use App\Support\JalaliDate;
use App\Support\PeriodLabel;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use DateInterval;
use DatePeriod;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Webkul\Invoice\Filament\Widgets\Concerns\HasInvoiceDashboardFilters;
use Webkul\Support\Filament\Concerns\HasChartTheme;

class RevenueOverTimeWidget extends ChartWidget
{
    use HasChartTheme, HasInvoiceDashboardFilters, HasWidgetShield;

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '300px';

    public function getHeading(): string|Htmlable|null
    {
        return __('invoices::filament/widgets/invoice-dashboard.revenue-over-time.heading');
    }

    public function getDescription(): string|Htmlable|null
    {
        return __('invoices::filament/widgets/invoice-dashboard.revenue-over-time.description');
    }

    protected function getData(): array
    {
        $query = $this->customerInvoices();

        $totals = $query
            ->where($query->qualifyColumn('payment_state'), 'paid')
            ->get(['invoice_date', 'amount_total_signed'])
            ->groupBy(fn ($invoice) => Carbon::parse($invoice->invoice_date)->format('Y-m-d'))
            ->map(fn ($group) => round((float) $group->sum('amount_total_signed'), 2));

        $days = $this->periodDays();

        $labels = [];
        $data = [];

        foreach ($days as $date) {
            $labels[] = PeriodLabel::day($date, 'M d');
            $data[] = $totals[$date->format('Y-m-d')] ?? 0;
        }

        return [
            'datasets' => [
                $this->gradientLineDataset($data),
            ],
            'labels'  => $labels,
            'xLabels' => $this->monthStartLabels($days),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'locale'              => $this->chartLocale(),
            'maintainAspectRatio' => false,
            'interaction'         => $this->chartInteraction('index'),
            'plugins'             => [
                'entrance' => ['type' => 'progressive-line', 'duration' => 700, 'stagger' => 22],

                'lineGradient' => $this->revenueLineGradient(),

                'legend'  => ['display' => false],
                'tooltip' => $this->chartTooltip(),
            ],
            'scales'              => $this->monthStartScales(),
        ];
    }

    /**
     * The axes, with the horizontal one drawing every label it is given: the data's own axis
     * labels (xLabels), which name only the start of each month. They travel with the data,
     * not the options, because a dashboard filter change sends Chart.js new data only.
     *
     * @return array<string, mixed>
     */
    protected function monthStartScales(): array
    {
        $scales = $this->cartesianScales(12);

        $scales['x']['ticks'] = [
            'color'       => $scales['x']['ticks']['color'],
            'autoSkip'    => false,
            'maxRotation' => 0,
        ];

        return $scales;
    }

    /**
     * One axis label per day of the period, blank except at the start of a month: Jalali
     * months in Persian, Gregorian months otherwise. The first day is labelled too when the
     * first month start lies far enough into the period (or there is none), so a short period
     * still names where it begins. Over more than four months only every second, third...
     * month is named (a year shows the start of each season), so the labels never run into
     * each other on a phone. A blank axis label
     * leaves the tooltip to the day's own label.
     *
     * @param  list<Carbon>  $days
     * @return list<string>
     */
    protected function monthStartLabels(array $days): array
    {
        $monthStarts = array_keys(array_filter($days, fn (Carbon $day): bool => $this->isMonthStart($day)));

        $step = max(1, (int) ceil(count($monthStarts) / 4));

        $labelled = array_values(array_filter($monthStarts, fn (int $position): bool => $position % $step === 0, ARRAY_FILTER_USE_KEY));

        if ($days !== [] && ($labelled[0] ?? PHP_INT_MAX) >= max(7, intdiv(count($days), 4))) {
            array_unshift($labelled, 0);
        }

        $labels = array_fill(0, count($days), '');

        foreach ($labelled as $index) {
            $labels[$index] = PeriodLabel::day($days[$index], 'M j');
        }

        return $labels;
    }

    /**
     * Every day of the dashboard period, its first and last day included and nothing after it.
     *
     * @return list<Carbon>
     */
    protected function periodDays(): array
    {
        [$start, $end] = $this->periodRange();

        $days = [];

        foreach (new DatePeriod($start->copy()->startOfDay(), new DateInterval('P1D'), $end->copy()->startOfDay(), DatePeriod::INCLUDE_END_DATE) as $date) {
            $days[] = Carbon::instance($date);
        }

        return $days;
    }

    protected function isMonthStart(Carbon $day): bool
    {
        if (JalaliDate::isActive()) {
            return JalaliDate::fromGregorian($day->year, $day->month, $day->day)[2] === 1;
        }

        return $day->day === 1;
    }

    protected function getType(): string
    {
        return 'line';
    }
}

<?php

namespace Webkul\Sale\Filament\Widgets;

use App\Support\PeriodLabel;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Illuminate\Contracts\Support\Htmlable;
use Webkul\Sale\Filament\Widgets\Concerns\HasSaleDashboardFilters;
use Webkul\Support\Filament\Widgets\DashboardChartWidget;

class MonthlySalesChart extends DashboardChartWidget
{
    use HasSaleDashboardFilters, HasWidgetShield;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    public function getHeading(): string|Htmlable|null
    {
        return __('sales::filament/widgets/sales-dashboard.monthly-sales.heading');
    }

    /**
     * Sales per month of the dashboard period. Amounts are summed per day in the database and
     * added into the months in PHP, so in Persian each bar is one whole Jalali month.
     */
    protected function getData(): array
    {
        $query = $this->saleOrders();

        $day = 'DATE('.$query->qualifyColumn('date_order').')';

        $revenues = $query
            ->selectRaw("{$day} as day, SUM(CASE WHEN currency_rate > 0 THEN amount_total / currency_rate ELSE amount_total END) as revenue")
            ->groupByRaw($day)
            ->pluck('revenue', 'day');

        [$start, $end] = $this->periodRange();

        $months = PeriodLabel::months($start, $end, 'M Y', translated: true);

        return [
            'datasets' => [
                $this->gradientLineDataset(
                    array_map(fn (float $revenue): float => round($revenue, 2), PeriodLabel::sumByMonth($revenues, $months)),
                    __('sales::filament/widgets/sales-dashboard.monthly-sales.revenue'),
                ),
            ],
            'labels' => array_column($months, 'label'),
        ];
    }

    /**
     * One ink line, without the green-orange-red gradient: orange is kept for accents.
     * Month names stay level and are thinned out instead of overlapping on a phone.
     */
    protected function getOptions(): array
    {
        $options = $this->lineChartOptions(12);

        $options['scales']['x']['ticks']['maxRotation'] = 0;
        $options['scales']['x']['ticks']['autoSkip'] = true;

        return $options;
    }

    protected function getType(): string
    {
        return 'line';
    }
}

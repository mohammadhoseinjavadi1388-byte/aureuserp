<?php

namespace Webkul\Crm\Filament\Widgets;

use App\Support\PeriodLabel;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Illuminate\Contracts\Support\Htmlable;
use Webkul\Crm\Filament\Widgets\Concerns\HasCRMDashboardFilters;
use Webkul\Support\Filament\Widgets\DashboardChartWidget;

class WonRevenueChart extends DashboardChartWidget
{
    use HasCRMDashboardFilters, HasWidgetShield;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    public function getHeading(): string|Htmlable|null
    {
        return __('crm::filament/widgets/crm-dashboard.won-revenue.heading');
    }

    /**
     * Won revenue per month of the dashboard period. Amounts are summed per day in the
     * database and added into the months in PHP, so in Persian each point is one Jalali month.
     */
    protected function getData(): array
    {
        $day = 'DATE(crm_leads.closed_at)';

        $revenues = $this->wonOpportunities()
            ->selectRaw("{$day} as day, SUM(crm_leads.expected_revenue) as revenue")
            ->groupByRaw($day)
            ->pluck('revenue', 'day');

        [$start, $end] = $this->periodRange();

        $months = PeriodLabel::months($start, $end, 'M Y', translated: true);

        return [
            'datasets' => [
                $this->gradientLineDataset(
                    array_map(fn (float $revenue): float => round($revenue, 2), PeriodLabel::sumByMonth($revenues, $months)),
                    __('crm::filament/widgets/crm-dashboard.won-revenue.revenue'),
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

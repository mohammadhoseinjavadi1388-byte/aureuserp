<?php

namespace Webkul\Support\Filament\Concerns;

use Filament\Widgets\StatsOverviewWidget\Stat;

trait BuildsDashboardStats
{
    /**
     * @param  list<float>  $series
     * @param  bool  $higherIsBetter  false for figures that should shrink, such as unpaid
     *                                invoices: a rise is then drawn as a warning, not as good news
     */
    protected function themedStat(string $label, string $icon, string $color, string $value, float $current, float $previous, array $series = [], ?string $title = null, bool $higherIsBetter = true): Stat
    {
        [$description, $descriptionIcon, $trendColor] = $this->statTrend($current, $previous, $higherIsBetter);

        $attributes = [
            'class' => 'dashboard-stat dashboard-stat--'.$color,
        ];

        if ($title !== null) {
            $attributes['title'] = $title;
        }

        $stat = Stat::make($label, $value)
            ->description($description)
            ->descriptionIcon($descriptionIcon)
            ->descriptionColor($trendColor)
            ->chartColor($color)
            ->icon($icon)
            ->extraAttributes($attributes);

        return $series === [] ? $stat : $stat->chart($series);
    }

    /**
     * The change against the previous period of the same length. Without anything in the
     * previous period there is nothing to compare with, so no trend is shown at all
     * (a change from nothing is not "100%").
     *
     * @return array{0: ?string, 1: ?string, 2: string}
     */
    protected function statTrend(float $current, float $previous, bool $higherIsBetter = true): array
    {
        if ($previous == 0.0) {
            return [null, null, 'gray'];
        }

        $percentage = round((($current - $previous) / abs($previous)) * 100, 1);

        $label = abs($percentage).'%';

        if ($percentage == 0.0) {
            return [$label, 'heroicon-m-minus', 'gray'];
        }

        $icon = $percentage < 0 ? 'heroicon-m-arrow-trending-down' : 'heroicon-m-arrow-trending-up';

        $isGood = ($percentage > 0) === $higherIsBetter;

        return [$label, $icon, $isGood ? 'success' : ($higherIsBetter ? 'danger' : 'warning')];
    }
}

<?php

namespace App\Filament\QueryBuilder\Operators\Concerns;

use App\Support\JalaliDate;
use Filament\QueryBuilder\Constraints\DateConstraint;
use Illuminate\Support\Carbon;

/**
 * Filament writes the date of a query-builder filter chip with Carbon's English
 * toFormattedDateString() («Jan 1, 2026»). In Persian the chip shows the Jalali date
 * («11 دی 1404») instead. Other locales keep Filament's own text.
 */
trait FormatsJalaliSummaryDate
{
    /**
     * @param  string  $summaryKey  the translation key of the summary, without the .direct or .inverse suffix
     */
    protected function jalaliSummary(string $summaryKey, bool $mayShowTime): string
    {
        return __(
            $summaryKey.($this->isInverse() ? '.inverse' : '.direct'),
            [
                'attribute' => $this->getConstraint()->getAttributeLabel(),
                'date'      => $this->jalaliSummaryDate($mayShowTime),
            ],
        );
    }

    protected function jalaliSummaryDate(bool $mayShowTime): ?string
    {
        $settings = $this->getSettings() ?? [];
        $constraint = $this->getConstraint();
        $hasTime = $mayShowTime && $constraint instanceof DateConstraint && $constraint->hasTime();

        if ((($settings['mode'] ?? null) === 'relative') && method_exists($this, 'resolveRelativeDate')) {
            $date = Carbon::parse($this->resolveRelativeDate($settings, $hasTime));

            return JalaliDate::format($date, ($hasTime && $this->isTimeBasedFilter($settings)) ? 'j F Y H:i' : 'j F Y');
        }

        $value = $this->getDateSetting('date');

        if ($value === null) {
            return null;
        }

        return JalaliDate::format(Carbon::parse($value), $hasTime ? 'j F Y H:i' : 'j F Y');
    }
}

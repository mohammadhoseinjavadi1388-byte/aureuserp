<?php

namespace Webkul\Account\Traits;

use App\Support\JalaliDate;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

trait FormatsGlobalSearchDates
{
    /**
     * A date in the global search result details, without the time: «23 آذر 1405» in Persian,
     * «Dec 14, 2026» elsewhere, and «—» when the record has no date.
     */
    protected static function formatGlobalSearchDate(CarbonInterface|string|null $date): string
    {
        if (blank($date)) {
            return '—';
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return JalaliDate::isActive()
            ? JalaliDate::format($date, 'j F Y')
            : $date->translatedFormat('M j, Y');
    }
}

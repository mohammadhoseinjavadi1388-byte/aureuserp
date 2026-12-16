<?php

namespace App\Filament\Forms\Components;

use App\Filament\Forms\Components\Concerns\HasJalaliCalendar;
use Filament\Forms\Components\DateTimePicker;

/**
 * Bound in place of Filament's DateTimePicker (see AppServiceProvider), so every date and
 * time field shows and picks Jalali dates in the Persian locale without touching the
 * places that create them.
 */
class JalaliDateTimePicker extends DateTimePicker
{
    use HasJalaliCalendar;
}

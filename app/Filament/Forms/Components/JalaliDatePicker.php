<?php

namespace App\Filament\Forms\Components;

use App\Filament\Forms\Components\Concerns\HasJalaliCalendar;
use Filament\Forms\Components\DatePicker;

/**
 * Bound in place of Filament's DatePicker (see AppServiceProvider), so every date field
 * shows and picks Jalali dates in the Persian locale without touching the places that
 * create them.
 */
class JalaliDatePicker extends DatePicker
{
    use HasJalaliCalendar;
}

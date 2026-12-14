<?php

namespace App\Filament\Tables\Columns\Summarizers;

use App\Filament\Tables\Columns\Summarizers\Concerns\FormatsPersianMoney;
use Filament\Tables\Columns\Summarizers\Average;

/**
 * Bound in place of Filament's Average summarizer (see AppServiceProvider), so a money
 * average in a table footer is written the same way as the money cells above it in the Persian locale.
 */
class PersianAverage extends Average
{
    use FormatsPersianMoney;
}

<?php

namespace App\Filament\Tables\Columns\Summarizers;

use App\Filament\Tables\Columns\Summarizers\Concerns\FormatsPersianMoney;
use Filament\Tables\Columns\Summarizers\Sum;

/**
 * Bound in place of Filament's Sum summarizer (see AppServiceProvider), so a money total
 * in a table footer is written the same way as the money cells above it in the Persian locale.
 */
class PersianSum extends Sum
{
    use FormatsPersianMoney;
}

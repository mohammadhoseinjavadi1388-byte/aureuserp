<?php

namespace App\Filament\Tables\Columns\Summarizers\Concerns;

use App\Support\PersianMoney;
use BackedEnum;
use Closure;
use Filament\Tables\Columns\Summarizers\Summarizer;

trait FormatsPersianMoney
{
    /**
     * In the Persian locale a money total is written like the cells above it: the number,
     * then the currency's own symbol, with the decimal places of the currency record
     * (PersianMoney). Filament's own closure stays in charge for every other locale, and
     * for a summarizer that asks for a locale of its own.
     */
    public function money(string|BackedEnum|Closure|null $currency = null, int $divideBy = 0, string|BackedEnum|Closure|null $locale = null, int|Closure|null $decimalPlaces = null): static
    {
        parent::money($currency, $divideBy, $locale, $decimalPlaces);

        $formatAsBefore = $this->formatStateUsing;

        $this->formatStateUsing(static function ($state, Summarizer $summarizer) use ($currency, $divideBy, $locale, $decimalPlaces, $formatAsBefore): mixed {
            if (! PersianMoney::isActive() || blank($state) || ! is_numeric($state) || $summarizer->evaluate($locale) !== null) {
                return $summarizer->evaluate($formatAsBefore, ['state' => $state]);
            }

            $currency = $summarizer->evaluate($currency) ?? $summarizer->getTable()->getDefaultCurrency();

            if ($divideBy) {
                $state /= $divideBy;
            }

            return PersianMoney::format(
                $state,
                $currency instanceof BackedEnum ? (string) $currency->value : $currency,
                $summarizer->evaluate($decimalPlaces),
            );
        });

        return $this;
    }
}

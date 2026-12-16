<?php

namespace App\Filament\QueryBuilder\Operators;

use App\Filament\QueryBuilder\Operators\Concerns\FormatsJalaliSummaryDate;
use App\Support\JalaliDate;
use Filament\QueryBuilder\Constraints\DateConstraint\Operators\IsBeforeOperator;

class JalaliIsBeforeOperator extends IsBeforeOperator
{
    use FormatsJalaliSummaryDate;

    public function getSummary(): string
    {
        if (! JalaliDate::isActive()) {
            return parent::getSummary();
        }

        return $this->jalaliSummary('filament-query-builder::query-builder.operators.date.is_before.summary', mayShowTime: true);
    }
}

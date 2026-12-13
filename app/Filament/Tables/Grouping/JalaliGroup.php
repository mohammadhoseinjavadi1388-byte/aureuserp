<?php

namespace App\Filament\Tables\Grouping;

use App\Support\JalaliDate;
use Carbon\CarbonInterface;
use Filament\Support\Contracts\HasLabel;
use Filament\Tables\Grouping\Group;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Bound in place of Filament's Group (see AppServiceProvider), so a table grouped by a
 * date shows Jalali group titles in the Persian locale. Grouping, ordering and the
 * group keys stay Gregorian; only the title a person reads changes.
 */
class JalaliGroup extends Group
{
    /**
     * @param  Model | array<string, mixed>  $record
     */
    protected function resolveTitle(Model|array $record): string|Htmlable|null
    {
        if (! $this->isDate() || ! JalaliDate::isActive()) {
            return parent::resolveTitle($record);
        }

        $column = $this->getColumn();

        $title = $this->getTitleFromRecordUsing
            ? $this->evaluate(
                $this->getTitleFromRecordUsing,
                namedInjections: [
                    'column' => $column,
                    'record' => $record,
                ],
                typedInjections: ($record instanceof Model) ? [
                    Model::class   => $record,
                    $record::class => $record,
                ] : [],
            )
            : Arr::get($record, $column);

        if ($title instanceof HasLabel) {
            $title = $title->getLabel();
        }

        if ($title instanceof Htmlable || blank($title)) {
            return $title;
        }

        if (! ($title instanceof CarbonInterface)) {
            $title = Carbon::parse($title);
        }

        return JalaliDate::format($title, $this->getTable()->getDefaultDateDisplayFormat());
    }
}

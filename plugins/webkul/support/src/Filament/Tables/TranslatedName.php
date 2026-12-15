<?php

namespace Webkul\Support\Filament\Tables;

use Closure;
use Filament\Tables\Grouping\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;
use Webkul\Support\Models\Concerns\HasTranslatedNames;

/**
 * Searches, sorts and groups a table on a country or currency by the name the viewer reads, in their
 * language, instead of the English name stored in the database: searching «ایران» finds the rows that
 * show «ایران», and sorting follows the viewer's alphabet. The relationship must be a belongs-to on a
 * model that uses HasTranslatedNames; without a relationship the table's own records are meant.
 */
class TranslatedName
{
    /**
     * For TextColumn::searchable(query: ...): rows whose name, in any form the model searches
     * (translated, stored or code), matches the search.
     */
    public static function search(?string $relationship = null): Closure
    {
        return function (Builder $query, string $search) use ($relationship): Builder {
            [$model, $column] = static::target($query->getModel(), $relationship);

            return $query->whereIn($query->qualifyColumn($column), $model::idsMatching($search));
        };
    }

    /**
     * For TextColumn::sortable(query: ...): rows in the alphabetical order of the name in the viewer's
     * language.
     */
    public static function sort(?string $relationship = null): Closure
    {
        return fn (Builder $query, string $direction): Builder => static::orderByTranslatedName($query, $relationship, $direction);
    }

    /**
     * A table group on the related record: one group per record, titled with its translated name, in
     * that name's alphabetical order. The group key is the foreign key, so selecting a whole group
     * selects the right rows whatever the viewer's language.
     */
    public static function group(string $relationship, ?string $id = null): Group
    {
        return Group::make($id ?? $relationship.'.name')
            ->getKeyFromRecordUsing(fn (Model $record): ?string => static::keyOf($record, $relationship))
            ->getTitleFromRecordUsing(fn (Model $record): ?string => $record->{$relationship}?->translatedName())
            ->orderQueryUsing(fn (Builder $query, string $direction): Builder => static::orderByTranslatedName($query, $relationship, $direction))
            ->scopeQueryByKeyUsing(fn (Builder $query, ?string $key): Builder => static::whereKeyIs($query, $relationship, $key));
    }

    public static function orderByTranslatedName(Builder $query, ?string $relationship, string $direction = 'asc'): Builder
    {
        [$model, $column] = static::target($query->getModel(), $relationship);

        $column = $query->qualifyColumn($column);

        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $ids = array_values($model::idsInNameOrder());

        if ($ids === []) {
            return $query->orderBy($column, $direction);
        }

        $cases = collect($ids)
            ->map(fn (int|string $id, int $position): string => 'when '.(int) $id.' then '.$position)
            ->implode(' ');

        $wrapped = $query->getQuery()->getGrammar()->wrap($column);

        return $query->orderByRaw("case {$wrapped} {$cases} else ".count($ids)." end {$direction}");
    }

    protected static function keyOf(Model $record, string $relationship): ?string
    {
        $key = $record->getAttribute(static::target($record, $relationship)[1]);

        return filled($key) ? (string) $key : null;
    }

    protected static function whereKeyIs(Builder $query, string $relationship, ?string $key): Builder
    {
        $column = $query->qualifyColumn(static::target($query->getModel(), $relationship)[1]);

        return blank($key) ? $query->whereNull($column) : $query->where($column, $key);
    }

    /**
     * The model with translated names and the column of the table's own model that holds its key.
     *
     * @return array{0: class-string<Model>, 1: string}
     */
    protected static function target(Model $model, ?string $relationship): array
    {
        if ($relationship === null) {
            static::ensureTranslated($model::class);

            return [$model::class, $model->getKeyName()];
        }

        $relation = $model->{$relationship}();

        if (! $relation instanceof BelongsTo) {
            throw new InvalidArgumentException("The {$relationship} relationship of ".$model::class.' must be a belongs-to relationship.');
        }

        static::ensureTranslated($relation->getRelated()::class);

        return [$relation->getRelated()::class, $relation->getForeignKeyName()];
    }

    /**
     * @param  class-string<Model>  $model
     */
    protected static function ensureTranslated(string $model): void
    {
        if (! in_array(HasTranslatedNames::class, class_uses_recursive($model), true)) {
            throw new InvalidArgumentException($model.' must use '.HasTranslatedNames::class.'.');
        }
    }
}

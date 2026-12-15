<?php

namespace Webkul\Partner\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use ReflectionMethod;
use Webkul\Security\Models\Scopes\OwnershipScope;
use Webkul\Security\Traits\HasOwnershipScope;

/**
 * Record scope for the REST API, the same one the panel applies through the ownership scope.
 *
 * As a validation rule it accepts an id (or a list of ids) only when the record exists and the
 * current user reaches it through the model's ownership scope: a user with individual or group
 * record access may only point at records the panel lists for them. Ids the record already
 * holds, such as the stored value on an update, stay valid, as the panel keeps the selected
 * option. A user with global record access reaches every record, so for them the rule is the
 * plain exists check it replaces.
 *
 * Resources use reaches() to tell whether a related record may be shown in full. The ids the
 * user reaches are read once per request and model, so a list response costs one query.
 *
 * Panel selects use ownedOrSelected() so they offer the same records the API accepts.
 */
class ReachableRecord implements ValidationRule
{
    /**
     * @var array<int, string>
     */
    protected array $alwaysAllowedIds;

    /**
     * @param  class-string<Model>  $model
     * @param  array<int, int|string|null>  $alwaysAllowed
     */
    public function __construct(protected string $model, array $alwaysAllowed = [])
    {
        $this->alwaysAllowedIds = collect($alwaysAllowed)
            ->filter(fn (mixed $id): bool => filled($id) && is_scalar($id))
            ->map(fn (mixed $id): string => (string) $id)
            ->values()
            ->all();
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $ids = collect(is_array($value) ? $value : [$value]);

        if ($ids->contains(fn (mixed $id): bool => ! is_scalar($id))) {
            $fail(__('partners::validation.reachable-record'));

            return;
        }

        $pendingIds = $ids
            ->map(fn (mixed $id): string => (string) $id)
            ->unique()
            ->reject(fn (string $id): bool => in_array($id, $this->alwaysAllowedIds, true))
            ->values();

        if ($pendingIds->isEmpty()) {
            return;
        }

        $foundCount = static::ownedQuery($this->model)
            ->whereKey($pendingIds->all())
            ->count();

        if ($foundCount < $pendingIds->count()) {
            $fail(__('partners::validation.reachable-record'));
        }
    }

    /**
     * Whether the current user reaches the record through its model's ownership scope.
     * Records of models without an ownership scope, and records of models whose ownership
     * scope is global (already applied when they were loaded), always count as reached.
     */
    public static function reaches(mixed $record): bool
    {
        if (! $record instanceof Model || ! static::hasOwnership($record::class)) {
            return true;
        }

        if ($record::hasGlobalScope(OwnershipScope::class)) {
            return true;
        }

        $reachableIds = static::reachableIds(static::ownershipModel($record::class));

        return $reachableIds === null || isset($reachableIds[$record->getKey()]);
    }

    /**
     * Counts the given records as reached for the rest of the request. Used for related records
     * the panel shows in full under a record the user reaches, such as the contacts and
     * addresses of the user's own customer.
     *
     * @param  iterable<mixed>  $records
     */
    public static function grant(iterable $records): void
    {
        foreach ($records as $record) {
            if (static::reaches($record)) {
                continue;
            }

            $model = static::ownershipModel($record::class);

            $reachableIds = static::reachableIds($model);

            $reachableIds[$record->getKey()] = true;

            request()->attributes->set(static::cacheKey($model), $reachableIds);
        }
    }

    /**
     * A where() constraint for a select's options: the records the current user reaches through
     * the model's ownership scope, plus the given ids, such as the value already selected, so a
     * record that already points at another user's record still shows it and saves unchanged.
     * A record the user creates from the select is theirs, so it is offered too. For a user with
     * global record access, and for models without an ownership scope, it adds nothing.
     *
     * @param  int|string|array<int, int|string|null>|null  $selected
     */
    public static function ownedOrSelected(mixed $selected = null): Closure
    {
        return function (Builder $query) use ($selected): void {
            $model = $query->getModel();

            if (! static::hasOwnership($model::class)) {
                return;
            }

            $query->ownership();

            if (blank($query->getQuery()->wheres)) {
                return;
            }

            $selectedIds = collect(Arr::wrap($selected))
                ->flatten()
                ->filter(fn (mixed $id): bool => filled($id) && is_scalar($id))
                ->values()
                ->all();

            if ($selectedIds !== []) {
                $query->orWhereIn($model->getQualifiedKeyName(), $selectedIds);
            }
        };
    }

    /**
     * The model's records filtered only by the ownership scope: no company or soft-delete
     * scope is added, so it differs from an exists check only by the ownership constraint.
     *
     * @param  class-string<Model>  $model
     */
    public static function ownedQuery(string $model): Builder
    {
        $query = $model::query()->withoutGlobalScopes();

        if (static::hasOwnership($model)) {
            $query->ownership();
        }

        return $query;
    }

    /**
     * The ids the current user reaches, keyed by id, or null when the user reaches every
     * record. Kept on the current request so each model is queried once per response.
     *
     * @param  class-string<Model>  $model
     * @return array<int|string, true>|null
     */
    protected static function reachableIds(string $model): ?array
    {
        $request = request();

        $cacheKey = static::cacheKey($model);

        if ($request->attributes->has($cacheKey)) {
            return $request->attributes->get($cacheKey);
        }

        $query = static::ownedQuery($model);

        $reachableIds = blank($query->getQuery()->wheres)
            ? null
            : array_fill_keys($query->pluck($query->getModel()->getQualifiedKeyName())->all(), true);

        $request->attributes->set($cacheKey, $reachableIds);

        return $reachableIds;
    }

    /**
     * @param  class-string<Model>  $model
     */
    protected static function cacheKey(string $model): string
    {
        return static::class.'|'.$model.'|'.auth()->id();
    }

    /**
     * The class that declares the model's ownership sources. Subclasses that share a table and
     * inherit their sources, such as the sales, accounting and contacts partners, then share one
     * cached list of reachable ids.
     *
     * @param  class-string<Model>  $model
     * @return class-string<Model>
     */
    protected static function ownershipModel(string $model): string
    {
        return (new ReflectionMethod($model, 'ownershipSources'))->getDeclaringClass()->getName();
    }

    /**
     * @param  class-string<Model>  $model
     */
    protected static function hasOwnership(string $model): bool
    {
        return in_array(HasOwnershipScope::class, class_uses_recursive($model), true);
    }
}

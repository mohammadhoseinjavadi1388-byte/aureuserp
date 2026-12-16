<?php

namespace Webkul\Chatter\Traits;

use BackedEnum;
use Carbon\CarbonInterface;
use Exception;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;
use UnitEnum;
use Webkul\Chatter\Models\Message;

trait HasLogActivity
{
    use HasChatter;

    abstract public function getModelTitle();

    /**
     * Boot the trait
     */
    public static function bootHasLogActivity()
    {
        static::created(fn (Model $model) => $model->logModelActivity('created'));
        static::updated(fn (Model $model) => ! $model->wasRecentlyCreated ? $model->logModelActivity('updated') : null);

        if (method_exists(static::class, 'bootSoftDeletes')) {
            static::deleted(function (Model $model) {
                if (method_exists($model, 'trashed') && $model->trashed()) {
                    $model->logModelActivity('soft_deleted');
                } else {
                    $model->logModelActivity('hard_deleted');
                }
            });
            static::restored(fn (Model $model) => $model->logModelActivity('restored'));
        } else {
            static::deleting(fn (Model $model) => $model->logModelActivity('deleted'));
        }
    }

    /**
     * Log model activity
     */
    public function logModelActivity(string $event): ?Model
    {
        $user = Filament::auth()->user() ?? Auth::user();

        try {
            $changes = $this->determineChanges($event);

            if (collect($changes)->isEmpty()) {
                return null;
            }

            $owner = $this->resolveChatterMessageOwner();

            return $this->addMessage([
                'type'             => 'notification',
                'log_name'         => 'default',
                'body'             => $this->generateActivityDescription($event),
                'messageable_type' => $owner->getMorphClass(),
                'messageable_id'   => $owner->getKey(),
                'causer_type'      => $user?->getMorphClass(),
                'causer_id'        => $user?->id,
                'event'            => $event,
                'properties'       => $changes,
            ]);
        } catch (Exception $e) {
            report($e);

            return null;
        }
    }

    /**
     * Get attributes to be logged.
     * Override this in your model to specify which attributes to log
     */
    protected function getLogAttributes(): array
    {
        $normalized = [];

        $attributes = method_exists($this, 'getLogAttributeLabels')
            ? $this->getLogAttributeLabels()
            : [];

        foreach ($attributes as $key => $value) {
            if (is_int($key)) {
                $normalized[$value] = $value;
            } else {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    /**
     * Get the relationship and attribute to log from the attribute key
     */
    protected function parseRelationAttribute(string $key): ?array
    {
        if (! str_contains($key, '.')) {
            return null;
        }

        $parts = explode('.', $key);
        $relation = $parts[0];
        $attribute = $parts[1];

        return [$relation, $attribute];
    }

    /**
     * Get related model value
     */
    protected function getRelatedValue($relation, $id, $attribute)
    {
        try {
            if (! method_exists($this, $relation)) {
                return null;
            }

            $relatedModel = $this->$relation()->getRelated();
            $instance = $relatedModel->find($id);

            return $instance ? $instance->$attribute : null;
        } catch (Exception $e) {
            Log::error("Error getting related value for {$relation}.{$attribute}: ".$e->getMessage());

            return null;
        }
    }

    /**
     * Get changes for all monitored attributes
     */
    protected function getAllAttributeChanges(): array
    {
        $changes = [];
        $original = $this->getOriginal();
        $current = $this->getDirty();
        $logAttributes = $this->getLogAttributes();

        foreach ($logAttributes as $key => $title) {
            if ($parsed = $this->parseRelationAttribute($key)) {
                [$relation, $attribute] = $parsed;
                $changes[$title] = $this->getRelationshipChanges($relation, $attribute, $original, $current);
            } else {
                $changes[$title] = $this->getDirectAttributeChanges($key, $original, $current);
            }
        }

        return array_filter($changes);
    }

    /**
     * Get changes for relationship attributes
     */
    protected function getRelationshipChanges(string $relation, string $attribute, array $original, array $current): ?array
    {
        try {
            if (! method_exists($this, $relation)) {
                return null;
            }

            $foreignKey = $this->$relation()->getForeignKeyName();

            if (array_key_exists($foreignKey, $current)) {
                $oldValue = $this->getRelatedValue($relation, $original[$foreignKey] ?? null, $attribute);
                $newValue = $this->getRelatedValue($relation, $current[$foreignKey], $attribute);

                if ($oldValue !== $newValue) {
                    return [
                        'type'      => 'modified',
                        'old_value' => $oldValue,
                        'new_value' => $newValue,
                        'relation'  => $relation,
                        'attribute' => $attribute,
                    ];
                }
            }
        } catch (Exception $e) {
            Log::error("Error tracking relationship changes for {$relation}.{$attribute}: ".$e->getMessage());
        }

        return null;
    }

    /**
     * The change of a column, with its values stored the locale-neutral way (see
     * formatAttributeValue()), the column it belongs to, and how the chatter formats it for
     * the reader (see logAttributeFormat()).
     *
     * @return array{type: string, old_value: mixed, new_value: mixed, attribute: string, format?: string, enum?: class-string<BackedEnum>}|null
     */
    protected function getDirectAttributeChanges(string $key, array $original, array $current): ?array
    {
        if (array_key_exists($key, $current)) {
            $oldValue = $this->formatAttributeValue($key, $original[$key] ?? null);
            $newValue = $this->formatAttributeValue($key, $current[$key]);

            if ($oldValue !== $newValue) {
                return [
                    'type'      => is_null($oldValue) ? 'added' : 'modified',
                    'old_value' => $oldValue,
                    'new_value' => $newValue,
                    'attribute' => $key,
                    ...$this->logAttributeFormat($key, $current[$key] ?? $original[$key] ?? null),
                ];
            }
        }

        return null;
    }

    /**
     * Determine changes in the model
     */
    protected function determineChanges(string $event): ?array
    {
        return match ($event) {
            'created' => $this->getModelAttributes(),
            'updated' => $this->getAllAttributeChanges(),
            default   => null
        };
    }

    /**
     * Get model attributes
     */
    protected function getModelAttributes(): array
    {
        $logAttributes = $this->getLogAttributes();
        $attributes = [];

        foreach ($logAttributes as $key => $title) {
            try {
                if ($parsed = $this->parseRelationAttribute($key)) {
                    [$relation, $attribute] = $parsed;

                    if (! method_exists($this, $relation)) {
                        continue;
                    }

                    $foreignKey = $this->$relation()->getForeignKeyName();
                    $attributes[$title] = $this->getRelatedValue($relation, $this->$foreignKey, $attribute);
                } else {
                    $attributes[$title] = $this->formatAttributeValue($key, $this->getAttribute($key));
                }
            } catch (Throwable $e) {
                Log::error("Error logging attribute {$key}: ".$e->getMessage());

                continue;
            }
        }

        return $attributes;
    }

    /**
     * The value of an attribute as the change log stores it: locale-neutral, so the chatter can
     * show it to every reader in their own language and calendar (see Message::changeRows()).
     * A yes/no attribute is stored as true or false, an enum as its backing value, a date as
     * 2026-12-15, a date-time as ISO 8601 and a decimal amount as a plain number with a dot and
     * no trailing zeros. The original attributes (cast) and the changed ones (raw) are written
     * alike, so an unchanged value is not logged as a change.
     */
    protected function formatAttributeValue(string $key, $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $format = $this->logAttributeFormat($key, $value);

        return match ($format['format'] ?? null) {
            'boolean'  => is_bool($value) ? $value : filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'enum'     => static::logEnumValue($format['enum'], $value),
            'date'     => static::logDateValue($value, isDateOnly: true),
            'datetime' => static::logDateValue($value, isDateOnly: false),
            'decimal'  => is_numeric($value) ? Message::plainNumber($value) : $value,
            default    => static::logPlainValue($value),
        };
    }

    /**
     * How the chatter formats a logged attribute for the reader: as yes/no, as the label of an
     * enum (whose class is stored with the change), as a date or a date-time in the reader's
     * calendar, or as a grouped number. Nothing is returned for any other attribute.
     *
     * @return array{format?: 'boolean'|'enum'|'date'|'datetime'|'decimal', enum?: class-string<BackedEnum>}
     */
    protected function logAttributeFormat(string $key, mixed $value): array
    {
        if (is_bool($value) || $this->hasCast($key, ['bool', 'boolean'])) {
            return ['format' => 'boolean'];
        }

        if ($enum = $this->logAttributeEnum($key)) {
            return ['format' => 'enum', 'enum' => $enum];
        }

        if ($value instanceof CarbonInterface || $this->isDateAttribute($key) || $this->isDateCastableWithCustomFormat($key)) {
            return ['format' => $this->isDateOnlyAttribute($key) ? 'date' : 'datetime'];
        }

        if ($this->hasCast($key, ['decimal', 'float', 'double', 'real'])) {
            return ['format' => 'decimal'];
        }

        return [];
    }

    /**
     * The labels of the logged attributes in the current language, keyed by attribute
     * ("state", "partner.name"). The chatter reads them to name a logged change in the
     * reader's language.
     *
     * @return array<string, string>
     */
    public function getChatterLogAttributeLabels(): array
    {
        return $this->getLogAttributes();
    }

    /**
     * The enum of a logged attribute, for the chatter to read the label of a logged value.
     *
     * @return class-string<BackedEnum>|null
     */
    public function getChatterLogAttributeEnum(string $key): ?string
    {
        return $this->logAttributeEnum($key);
    }

    /**
     * How a logged attribute's values are shown (boolean, enum, date, datetime or decimal), for
     * the chatter to read changes that were logged before the format was stored with them.
     */
    public function getChatterLogAttributeFormat(string $key): ?string
    {
        return $this->logAttributeFormat($key, null)['format'] ?? null;
    }

    /**
     * The enum of a logged attribute: its cast, or, for a column that is stored without an enum
     * cast, the enum the model names in getLogAttributeEnums().
     *
     * @return class-string<BackedEnum>|null
     */
    protected function logAttributeEnum(string $key): ?string
    {
        $enums = method_exists($this, 'getLogAttributeEnums') ? $this->getLogAttributeEnums() : [];

        $enum = $enums[$key] ?? $this->getCasts()[$key] ?? null;

        if (! is_string($enum) || ! enum_exists($enum) || ! is_subclass_of($enum, BackedEnum::class)) {
            return null;
        }

        return $enum;
    }

    /**
     * Whether a date attribute holds a date without a time of day.
     */
    protected function isDateOnlyAttribute(string $key): bool
    {
        $cast = (string) ($this->getCasts()[$key] ?? '');

        return $this->hasCast($key, ['date', 'immutable_date'])
            || str_starts_with($cast, 'date:')
            || str_starts_with($cast, 'immutable_date:');
    }

    /**
     * The backing value of an enum case, or the stored value when no case matches it.
     *
     * @param  class-string<BackedEnum>  $enum
     */
    protected static function logEnumValue(string $enum, mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        try {
            return $enum::tryFrom($value)?->value ?? $value;
        } catch (Throwable) {
            return $value;
        }
    }

    /**
     * A date as 2026-12-15, or a date-time in ISO 8601 with its offset. The original value is
     * a Carbon instance and the changed one a raw string, so both are read as dates first.
     */
    protected static function logDateValue(mixed $value, bool $isDateOnly): mixed
    {
        try {
            $date = $value instanceof CarbonInterface ? $value : Carbon::parse($value);
        } catch (Throwable) {
            return $value;
        }

        return $isDateOnly ? $date->format('Y-m-d') : $date->toIso8601String();
    }

    /**
     * Any other value as it is; a JSON string is stored as the data it holds, with its keys
     * sorted.
     */
    protected static function logPlainValue(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if (
            is_string($value)
            && json_decode($value, true)
        ) {
            $value = json_decode($value, true);
        }

        if (is_array($value)) {
            static::ksortRecursive($value);
        }

        return $value;
    }

    /**
     * Sort array recursively
     */
    protected static function ksortRecursive(&$array)
    {
        if (! is_array($array)) {
            return;
        }

        ksort($array);

        foreach ($array as &$value) {
            if (is_array($value)) {
                static::ksortRecursive($value);
            }
        }
    }

    /**
     * Generate activity description
     */
    protected function generateActivityDescription(string $event): string
    {
        $modelName = $this->getModelTitle();

        return match ($event) {
            'created'      => __('chatter::traits/has-log-activity.activity-log-failed.events.created', [
                'model' => $modelName,
            ]),
            'updated'      => __('chatter::traits/has-log-activity.activity-log-failed.events.updated', [
                'model' => $modelName,
            ]),
            'deleted'      => __('chatter::traits/has-log-activity.activity-log-failed.events.deleted', [
                'model' => $modelName,
            ]),
            'soft_deleted' => __('chatter::traits/has-log-activity.activity-log-failed.events.soft-deleted', [
                'model' => $modelName,
            ]),
            'hard_deleted' => __('chatter::traits/has-log-activity.activity-log-failed.events.hard-deleted', [
                'model' => $modelName,
            ]),
            'restored'     => __('chatter::traits/has-log-activity.activity-log-failed.events.restored', [
                'model' => $modelName,
            ]),
            default        => $event
        };
    }
}

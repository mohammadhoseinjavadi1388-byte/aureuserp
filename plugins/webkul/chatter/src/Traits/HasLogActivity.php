<?php

namespace Webkul\Chatter\Traits;

use App\Support\JalaliDate;
use BackedEnum;
use Carbon\CarbonInterface;
use Exception;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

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
     * The value of an attribute as the chatter shows it, written the same way whether it comes
     * from the original attributes (cast) or from the changed ones (raw), so an unchanged value
     * is not logged as a change and the two sides of a change read alike: a yes/no attribute
     * reads «Yes → No» in the user's language, an enum its label, a date the user's calendar,
     * and a decimal amount a grouped number without trailing zeros.
     */
    protected function formatAttributeValue(string $key, $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value) || $this->hasCast($key, ['bool', 'boolean'])) {
            return static::formatLogBoolean($value);
        }

        if ($enum = $this->logAttributeEnum($key)) {
            return static::formatLogEnum($enum, $value);
        }

        if ($value instanceof CarbonInterface || $this->isDateAttribute($key) || $this->isDateCastableWithCustomFormat($key)) {
            return $this->formatLogDate($key, $value);
        }

        if (is_numeric($value) && $this->hasCast($key, ['decimal', 'float', 'double', 'real'])) {
            return static::formatLogNumber($value);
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
     * Yes or no in the user's language. The raw value of a boolean column may be 1, "0" or a
     * real boolean.
     */
    protected static function formatLogBoolean(mixed $value): string
    {
        $isTrue = is_bool($value) ? $value : filter_var($value, FILTER_VALIDATE_BOOLEAN);

        return $isTrue
            ? __('chatter::traits/has-log-activity.values.yes')
            : __('chatter::traits/has-log-activity.values.no');
    }

    /**
     * The label of an enum case, or the stored value when no case matches it.
     *
     * @param  class-string<BackedEnum>  $enum
     */
    protected static function formatLogEnum(string $enum, mixed $value): mixed
    {
        try {
            $case = $value instanceof BackedEnum ? $value : $enum::tryFrom($value);
        } catch (Throwable) {
            return $value;
        }

        if (! $case instanceof BackedEnum) {
            return $value;
        }

        return method_exists($case, 'getLabel') ? $case->getLabel() : $case->value;
    }

    /**
     * A date in the user's calendar: «1405/09/24» in Persian, 2026-12-15 otherwise, with the
     * time for a date-time attribute. The original value is a Carbon instance and the changed
     * one a raw string, so both are read as dates first.
     */
    protected function formatLogDate(string $key, mixed $value): mixed
    {
        try {
            $date = $value instanceof CarbonInterface ? $value : Carbon::parse($value);
        } catch (Throwable) {
            return $value;
        }

        $cast = (string) ($this->getCasts()[$key] ?? '');

        $isDateOnly = $this->hasCast($key, ['date', 'immutable_date'])
            || str_starts_with($cast, 'date:')
            || str_starts_with($cast, 'immutable_date:');

        $format = $isDateOnly ? 'Y/m/d' : 'Y/m/d H:i';

        if (JalaliDate::isActive()) {
            return JalaliDate::format($date, $format);
        }

        return $date->format($isDateOnly ? 'Y-m-d' : 'Y-m-d H:i');
    }

    /**
     * A decimal amount with grouped digits and no trailing zeros, so the stored «0.0000» and the
     * typed «980000000» read «0» and «980,000,000». Digits stay Latin; the font draws them.
     */
    protected static function formatLogNumber(int|float|string $value): string
    {
        $number = (string) $value;

        $decimals = str_contains($number, '.')
            ? strlen(rtrim(substr($number, strpos($number, '.') + 1), '0'))
            : 0;

        return number_format((float) $value, $decimals, '.', ',');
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

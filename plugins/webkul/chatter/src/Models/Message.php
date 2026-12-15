<?php

namespace Webkul\Chatter\Models;

use App\Support\JalaliDate;
use BackedEnum;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;
use Webkul\Chatter\Services\ChatterNotificationService;
use Webkul\Security\Models\User;
use Webkul\Support\Models\ActivityType;
use Webkul\Support\Models\Company;
use Webkul\Support\Traits\BelongsToCompany;

class Message extends Model
{
    use BelongsToCompany;

    /**
     * What the change log needs to know about the logged fields of a record class, per
     * language, read once per request (see resolveLoggedFields()).
     *
     * @var array<string, array{labels: array<string, string>, attributes: array<string, string>, enums: array<string, class-string<BackedEnum>>}>
     */
    protected static array $loggedFields = [];

    /**
     * The words for yes and no of every supported language, per reader's language.
     *
     * @var array<string, array<int, string>>
     */
    protected static array $yesNoWords = [];

    protected $table = 'chatter_messages';

    protected $fillable = [
        'company_id',
        'activity_type_id',
        'messageable_type',
        'messageable_id',
        'type',
        'name',
        'subject',
        'body',
        'summary',
        'is_internal',
        'date_deadline',
        'pinned_at',
        'log_name',
        'event',
        'assigned_to',
        'causer_type',
        'causer_id',
        'properties',
    ];

    protected $casts = [
        'properties'    => 'array',
        'date_deadline' => 'date',
    ];

    public function messageable(): MorphTo
    {
        return $this->morphTo();
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function activityType()
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id');
    }

    public function causer()
    {
        return $this->morphTo();
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function setPropertiesAttribute($value)
    {
        $this->attributes['properties'] = json_encode($value);
    }

    public static function boot()
    {
        parent::boot();

        $user = Filament::auth()->user() ?? Auth::user();

        if ($user) {
            static::creating(function ($data) use ($user) {
                DB::transaction(function () use ($data, $user) {
                    $data->causer_type = $user->getMorphClass();
                    $data->causer_id = $user->id;
                });
            });

            static::updating(function ($data) use ($user) {
                $data->causer_type = $user->getMorphClass();
                $data->causer_id = $user->id;
            });
        }

        static::created(function (Message $message) {
            app()->terminating(function () use ($message) {
                $message->unsetRelation('messageable');

                app(ChatterNotificationService::class)->notifyFollowers($message);
            });
        });

        static::deleting(function (Message $message): void {
            $message->attachments()
                ->withoutGlobalScopes()
                ->get()
                ->each
                ->delete();
        });
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'message_id');
    }

    /**
     * The logged changes as the chatter shows them to the reader, keyed by field label in the
     * reader's language. The change log stores locale-neutral values with the column and its
     * format (see HasLogActivity::formatAttributeValue()); they are formatted here, for the
     * reader: yes/no and enum labels in the reader's language, dates in the reader's calendar
     * and decimal amounts as grouped numbers.
     *
     * Changes logged earlier carry no format. They keep the earlier reading: a list reads as a
     * comma-separated list, a raw timestamp in the reader's calendar, a yes/no change logged
     * as a word on one side and a raw 1 or 0 on the other as yes or no on both sides, a raw
     * decimal such as «0.0000» as a grouped number, and a raw enum value as the enum's label.
     * Their field is found from its label in any supported language. Words that were already
     * translated when they were logged are shown as they were stored.
     *
     * @return array<string, array{type: string, old_value: mixed, new_value: mixed}>
     */
    public function changeRows(): array
    {
        $rows = [];

        $fields = $this->loggedFields();

        foreach (is_array($this->properties) ? $this->properties : [] as $field => $change) {
            if (! is_array($change)) {
                continue;
            }

            $attribute = static::changedAttribute($change) ?? $fields['attributes'][$field] ?? null;

            $enum = static::backedEnum($change['enum'] ?? null) ?? ($attribute !== null ? $fields['enums'][$attribute] ?? null : null);

            $oldValue = $change['old_value'] ?? null;
            $newValue = $change['new_value'] ?? null;

            if (is_string($change['format'] ?? null)) {
                $oldValue = static::formattedValue($change['format'], $enum, $oldValue);
                $newValue = static::formattedValue($change['format'], $enum, $newValue);
            } elseif ($enum !== null) {
                $oldValue = static::enumLabel($enum, $oldValue);
                $newValue = static::enumLabel($enum, $newValue);
            } elseif (static::isLoggedYesNo($oldValue, $newValue)) {
                $oldValue = static::yesNoLabel($oldValue);
                $newValue = static::yesNoLabel($newValue);
            } elseif (static::isLoggedDecimal($oldValue, $newValue) || (isset($fields['decimals'][$attribute]) && static::isNumberChange($oldValue, $newValue))) {
                $oldValue = static::decimalLabel($oldValue);
                $newValue = static::decimalLabel($newValue);
            }

            $label = $attribute !== null ? ($fields['labels'][$attribute] ?? $field) : $field;

            $rows[$label] = [
                'type'      => (string) ($change['type'] ?? 'modified'),
                'old_value' => static::changeValueLabel($oldValue),
                'new_value' => static::changeValueLabel($newValue),
            ];
        }

        return $rows;
    }

    /**
     * A locale-neutral number: digits with a dot and no trailing zeros, such as «12.5» for
     * «12.5000» and «980000000». The change log stores decimal amounts this way.
     */
    public static function plainNumber(int|float|string $value): string
    {
        $number = is_float($value) ? sprintf('%.10F', $value) : trim((string) $value);

        if (! preg_match('/^([+-]?)(\d*)(?:\.(\d*))?$/', $number, $parts) || ($parts[2] === '' && ($parts[3] ?? '') === '')) {
            return $number;
        }

        $integer = ltrim($parts[2], '0') ?: '0';

        $fraction = rtrim($parts[3] ?? '', '0');

        $sign = $parts[1] === '-' && ($integer !== '0' || $fraction !== '') ? '-' : '';

        return $sign.$integer.($fraction !== '' ? '.'.$fraction : '');
    }

    /**
     * The column a change was logged for: "state" for a column, "partner.name" for a relation.
     * Changes logged before the column was stored with them have none.
     */
    protected static function changedAttribute(array $change): ?string
    {
        $attribute = $change['attribute'] ?? null;

        if (! is_string($attribute) || $attribute === '') {
            return null;
        }

        $relation = $change['relation'] ?? null;

        return is_string($relation) && $relation !== '' ? $relation.'.'.$attribute : $attribute;
    }

    /**
     * A stored value in the reader's language and calendar, as its format says.
     *
     * @param  class-string<BackedEnum>|null  $enum
     */
    protected static function formattedValue(string $format, ?string $enum, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($format) {
            'boolean'  => static::yesNoLabel($value),
            'enum'     => $enum !== null ? static::enumLabel($enum, $value) : $value,
            'date'     => static::dateLabel($value, hasTime: false),
            'datetime' => static::dateLabel($value, hasTime: true),
            'decimal'  => is_numeric($value) ? static::decimalLabel($value) : $value,
            default    => $value,
        };
    }

    /**
     * The fields the record class this message belongs to logs, for the reader's language.
     *
     * @return array{labels: array<string, string>, attributes: array<string, string>, enums: array<string, class-string<BackedEnum>>, decimals: array<string, true>}
     */
    protected function loggedFields(): array
    {
        $type = $this->messageable_type;

        if (! is_string($type) || ! class_exists($type)) {
            return ['labels' => [], 'attributes' => [], 'enums' => [], 'decimals' => []];
        }

        return static::$loggedFields[$type.'|'.app()->getLocale()] ??= static::resolveLoggedFields($type);
    }

    /**
     * The labels of the logged fields in the reader's language keyed by column, the columns
     * keyed by their label in any supported language (a label two columns share in a language
     * names neither), the enums of the columns, and the columns that hold decimal amounts.
     *
     * @param  class-string  $type
     * @return array{labels: array<string, string>, attributes: array<string, string>, enums: array<string, class-string<BackedEnum>>, decimals: array<string, true>}
     */
    protected static function resolveLoggedFields(string $type): array
    {
        $fields = ['labels' => [], 'attributes' => [], 'enums' => [], 'decimals' => []];

        try {
            $record = new $type;

            if (! method_exists($record, 'getChatterLogAttributeLabels') || ! method_exists($record, 'getChatterLogAttributeEnum')) {
                return $fields;
            }

            $fields['labels'] = array_filter($record->getChatterLogAttributeLabels(), 'is_string');

            $locales = array_unique([app()->getLocale(), ...array_keys(config('app.supported_locales', []))]);

            foreach ($locales as $locale) {
                $labels = static::labelsIn($record, (string) $locale);

                $counts = array_count_values($labels);

                foreach ($labels as $attribute => $label) {
                    if ($counts[$label] === 1) {
                        $fields['attributes'][$label] ??= $attribute;
                    }
                }
            }

            foreach (array_keys($fields['labels']) as $attribute) {
                if ($enum = $record->getChatterLogAttributeEnum($attribute)) {
                    $fields['enums'][$attribute] = $enum;
                }

                if (method_exists($record, 'getChatterLogAttributeFormat') && $record->getChatterLogAttributeFormat($attribute) === 'decimal') {
                    $fields['decimals'][$attribute] = true;
                }
            }
        } catch (Throwable) {
            return ['labels' => [], 'attributes' => [], 'enums' => [], 'decimals' => []];
        }

        return $fields;
    }

    /**
     * The labels of the logged fields of a record in a language.
     *
     * @return array<string, string>
     */
    protected static function labelsIn(Model $record, string $locale): array
    {
        $translator = app('translator');

        $current = $translator->getLocale();

        try {
            $translator->setLocale($locale);

            return array_filter($record->getChatterLogAttributeLabels(), 'is_string');
        } catch (Throwable) {
            return [];
        } finally {
            $translator->setLocale($current);
        }
    }

    /**
     * The enum class a change names, when it is a backed enum.
     *
     * @return class-string<BackedEnum>|null
     */
    protected static function backedEnum(mixed $enum): ?string
    {
        return is_string($enum) && enum_exists($enum) && is_subclass_of($enum, BackedEnum::class) ? $enum : null;
    }

    /**
     * The label of the enum case a raw value names, or the value itself when it names none.
     *
     * @param  class-string<BackedEnum>  $enum
     */
    protected static function enumLabel(string $enum, mixed $value): mixed
    {
        if (! is_string($value) && ! is_int($value)) {
            return $value;
        }

        try {
            $case = $enum::tryFrom($value);
        } catch (Throwable) {
            return $value;
        }

        if (! $case instanceof BackedEnum) {
            return $value;
        }

        return method_exists($case, 'getLabel') ? $case->getLabel() : $case->value;
    }

    /**
     * Whether a change is a yes/no change: at least one side is a yes/no word and every other
     * side is empty, a boolean, or a raw 1 or 0.
     */
    protected static function isLoggedYesNo(mixed $oldValue, mixed $newValue): bool
    {
        $hasWord = false;

        foreach ([$oldValue, $newValue] as $value) {
            if ($value === null) {
                continue;
            }

            if (static::yesNoWord($value) !== null) {
                $hasWord = true;

                continue;
            }

            if (! is_bool($value) && ! in_array($value, [0, 1, '0', '1'], true)) {
                return false;
            }
        }

        return $hasWord;
    }

    /**
     * True for a yes word, false for a no word, null for anything else. The English words are
     * the ones the change log wrote before it translated them; the words of every supported
     * language are the ones it wrote while it translated them for the writer.
     */
    protected static function yesNoWord(mixed $value): ?bool
    {
        if (! is_string($value)) {
            return null;
        }

        foreach (['yes' => true, 'no' => false] as $word => $isYes) {
            if (in_array($value, static::yesNoWords($word), true)) {
                return $isYes;
            }
        }

        return null;
    }

    /**
     * The word for yes or no in English and in every supported language.
     *
     * @return array<int, string>
     */
    protected static function yesNoWords(string $word): array
    {
        $locales = array_unique([app()->getLocale(), 'en', ...array_keys(config('app.supported_locales', []))]);

        return static::$yesNoWords[$word.'|'.app()->getLocale()] ??= array_values(array_unique(array_map(
            fn (string $locale): string => (string) __('chatter::traits/has-log-activity.values.'.$word, [], $locale),
            $locales,
        )));
    }

    protected static function yesNoLabel(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $isYes = static::yesNoWord($value) ?? filter_var($value, FILTER_VALIDATE_BOOLEAN);

        return $isYes
            ? __('chatter::traits/has-log-activity.values.yes')
            : __('chatter::traits/has-log-activity.values.no');
    }

    /**
     * Whether a change is a number change logged before decimal amounts were formatted: one side
     * is a raw decimal such as «0.0000» and every other side is empty or a number.
     */
    protected static function isLoggedDecimal(mixed $oldValue, mixed $newValue): bool
    {
        $hasDecimal = false;

        foreach ([$oldValue, $newValue] as $value) {
            if ($value === null) {
                continue;
            }

            if (is_string($value) && preg_match('/^-?\d+\.\d+$/', $value)) {
                $hasDecimal = true;

                continue;
            }

            if (! is_int($value) && ! is_float($value)) {
                return false;
            }
        }

        return $hasDecimal;
    }

    /**
     * Whether every side of a change is empty or a plain number, such as the amounts of a decimal
     * column that were logged as whole numbers before the format was stored with them.
     */
    protected static function isNumberChange(mixed $oldValue, mixed $newValue): bool
    {
        $values = array_filter([$oldValue, $newValue], fn (mixed $value): bool => $value !== null);

        foreach ($values as $value) {
            if (! is_int($value) && ! is_float($value) && ! (is_string($value) && preg_match('/^-?\d+(\.\d+)?$/', $value))) {
                return false;
            }
        }

        return $values !== [];
    }

    /**
     * A number with grouped digits and no trailing zeros: «0.0000» reads «0» and 980000000 reads
     * «980,000,000». Digits stay Latin; the font draws them.
     */
    protected static function decimalLabel(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $number = static::plainNumber(is_int($value) || is_float($value) ? $value : (string) $value);

        if (! preg_match('/^(-?)(\d+)(\.\d+)?$/', $number, $parts)) {
            return $number;
        }

        return $parts[1].strrev(implode(',', str_split(strrev($parts[2]), 3))).($parts[3] ?? '');
    }

    /**
     * A logged value as text. A raw timestamp («2026-12-14T00:00:00.000000Z» or
     * «2026-12-14 08:30:00») reads as a date in the user's calendar, with the time only when it
     * is not midnight.
     */
    protected static function changeValueLabel(mixed $value): mixed
    {
        if (is_array($value)) {
            return collect($value)->flatten()->filter(fn (mixed $item): bool => $item !== null && $item !== '')->implode(', ');
        }

        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:?\d{2})?)?$/', $value)) {
            return $value;
        }

        return static::dateLabel($value, hasTime: null);
    }

    /**
     * A stored date in the reader's calendar: «1405/09/24» in Persian, 2026-12-15 otherwise. A
     * date-time is shown in the display time zone with its time; with $hasTime null the time
     * is shown only when the stored value is not midnight, so a plain date never moves a day.
     */
    protected static function dateLabel(mixed $value, ?bool $hasTime): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        try {
            $date = Carbon::parse($value);
        } catch (Throwable) {
            return $value;
        }

        if ($hasTime !== false) {
            $date = $date->setTimezone(config('app.timezone'));

            $hasTime ??= $date->format('H:i:s') !== '00:00:00';
        }

        if ($hasTime) {
            $date = $date->setTimezone(JalaliDate::displayTimezone());
        }

        if (JalaliDate::isActive()) {
            return JalaliDate::format($date, $hasTime ? 'Y/m/d H:i' : 'Y/m/d');
        }

        return $date->format($hasTime ? 'Y-m-d H:i' : 'Y-m-d');
    }
}

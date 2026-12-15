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
     * The enums of logged fields per record class and language, read once per request.
     *
     * @var array<string, array<string, class-string<BackedEnum>>>
     */
    protected static array $loggedFieldEnums = [];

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
     * The logged changes as the chatter shows them, keyed by field label. Both sides of a
     * change read the same way: a list reads as a comma-separated list, a date logged as a raw
     * timestamp reads in the user's calendar, and a yes/no change logged before yes/no values
     * were translated (the English «Yes» or «No» on one side, a raw 1 or 0 on the other) reads
     * as yes or no in the user's language on both sides. A raw enum value logged before the
     * record named the enum of that field (getLogAttributeEnums()) reads as the enum's label.
     *
     * @return array<string, array{type: string, old_value: mixed, new_value: mixed}>
     */
    public function changeRows(): array
    {
        $rows = [];

        $fieldEnums = $this->loggedFieldEnums();

        foreach (is_array($this->properties) ? $this->properties : [] as $field => $change) {
            if (! is_array($change)) {
                continue;
            }

            $oldValue = $change['old_value'] ?? null;
            $newValue = $change['new_value'] ?? null;

            if ($enum = $fieldEnums[$field] ?? null) {
                $oldValue = static::enumLabel($enum, $oldValue);
                $newValue = static::enumLabel($enum, $newValue);
            } elseif (static::isLoggedYesNo($oldValue, $newValue)) {
                $oldValue = static::yesNoLabel($oldValue);
                $newValue = static::yesNoLabel($newValue);
            } elseif (static::isLoggedDecimal($oldValue, $newValue)) {
                $oldValue = static::decimalLabel($oldValue);
                $newValue = static::decimalLabel($newValue);
            }

            $rows[$field] = [
                'type'      => (string) ($change['type'] ?? 'modified'),
                'old_value' => static::changeValueLabel($oldValue),
                'new_value' => static::changeValueLabel($newValue),
            ];
        }

        return $rows;
    }

    /**
     * The enums the record this message belongs to names for its logged fields, keyed by the
     * field label the change log writes.
     *
     * @return array<string, class-string<BackedEnum>>
     */
    protected function loggedFieldEnums(): array
    {
        $type = $this->messageable_type;

        if (! is_string($type) || ! class_exists($type)) {
            return [];
        }

        return static::$loggedFieldEnums[$type.'|'.app()->getLocale()] ??= static::resolveLoggedFieldEnums($type);
    }

    /**
     * @param  class-string  $type
     * @return array<string, class-string<BackedEnum>>
     */
    protected static function resolveLoggedFieldEnums(string $type): array
    {
        try {
            $record = new $type;

            if (! method_exists($record, 'getLogAttributeEnums') || ! method_exists($record, 'getLogAttributeLabels')) {
                return [];
            }

            $labels = $record->getLogAttributeLabels();
            $enums = [];

            foreach ($record->getLogAttributeEnums() as $attribute => $enum) {
                $label = $labels[$attribute] ?? null;

                if (is_string($label) && is_string($enum) && enum_exists($enum) && is_subclass_of($enum, BackedEnum::class)) {
                    $enums[$label] = $enum;
                }
            }

            return $enums;
        } catch (Throwable) {
            return [];
        }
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
     * the ones the change log wrote before it translated them.
     */
    protected static function yesNoWord(mixed $value): ?bool
    {
        if (! is_string($value)) {
            return null;
        }

        return match ($value) {
            'Yes', __('chatter::traits/has-log-activity.values.yes') => true,
            'No', __('chatter::traits/has-log-activity.values.no')   => false,
            default                                                   => null,
        };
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
     * A number with grouped digits and no trailing zeros, the way the change log now writes a
     * decimal amount: «0.0000» reads «0» and 980000000 reads «980,000,000».
     */
    protected static function decimalLabel(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $number = (string) $value;

        $decimals = str_contains($number, '.')
            ? strlen(rtrim(substr($number, strpos($number, '.') + 1), '0'))
            : 0;

        return number_format((float) $value, $decimals, '.', ',');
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

        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2}:\d{2}(\.\d+)?Z?)?$/', $value)) {
            return $value;
        }

        try {
            $date = Carbon::parse($value)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return $value;
        }

        $hasTime = $date->format('H:i:s') !== '00:00:00';

        if (JalaliDate::isActive()) {
            return JalaliDate::format($date, $hasTime ? 'Y/m/d H:i' : 'Y/m/d');
        }

        return $date->format($hasTime ? 'Y-m-d H:i' : 'Y-m-d');
    }
}

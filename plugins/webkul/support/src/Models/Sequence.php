<?php

namespace Webkul\Support\Models;

use App\Support\JalaliDate;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Webkul\Support\Enums\SequenceResetFrequency;
use Webkul\Support\Traits\BelongsToCompany;

class Sequence extends Model
{
    use BelongsToCompany;

    protected $table = 'sequences';

    protected $fillable = [
        'code',
        'scope_type',
        'scope_id',
        'variant',
        'name',
        'prefix',
        'suffix',
        'padding',
        'next_number',
        'step',
        'reset_frequency',
        'period_key',
        'company_id',
    ];

    protected $casts = [
        'padding'         => 'integer',
        'next_number'     => 'integer',
        'step'            => 'integer',
        'reset_frequency' => SequenceResetFrequency::class,
    ];

    public static function autoAssignsCompany(): bool
    {
        return false;
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($sequence) {
            if ($sequence->exists && $sequence->isDirty('reset_frequency')) {
                $sequence->period_key = null;
            }
        });
    }

    public function scope(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'scope_type', 'scope_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function consumeNumber(?CarbonInterface $date = null): string
    {
        $date ??= now();

        $periodKey = $this->periodKeyFor($date);

        if ($periodKey === null || $this->period_key === null) {
            $this->period_key = $periodKey;
        } elseif ($periodKey !== $this->period_key) {
            $this->next_number = 1;
            $this->period_key = $periodKey;
        }

        $number = max(1, $this->next_number);

        $this->next_number = $number + max(1, $this->step);

        $this->save();

        return $this->formatNumber($number, $date);
    }

    public function formatNumber(int $number, ?CarbonInterface $date = null): string
    {
        $date ??= now();

        return $this->interpolate($this->prefix, $date)
            .str_pad((string) $number, max(1, $this->padding), '0', STR_PAD_LEFT)
            .$this->interpolate($this->suffix, $date);
    }

    /**
     * Whether numbers of this company follow the Solar Hijri (Jalali) calendar, so they read
     * INV/1405/00001 and a yearly sequence restarts on 1 Farvardin. They do for a company in Iran.
     * This is decided by the company, never by the viewer's language, so a document's number does
     * not depend on who creates it. Without a company the main company decides.
     */
    public static function usesJalaliCalendarFor(?int $companyId): bool
    {
        $query = Company::withoutGlobalScopes()->with('country');

        $company = $companyId
            ? $query->find($companyId)
            : $query->whereNull('parent_id')->orderBy('id')->first();

        return strtoupper((string) $company?->country?->code) === 'IR';
    }

    /**
     * The year, month and day a document dated $date is numbered under: Jalali for a company in
     * Iran, Gregorian elsewhere. Every place that writes a year into a document number uses this.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public static function calendarPartsFor(CarbonInterface $date, ?int $companyId): array
    {
        if (static::usesJalaliCalendarFor($companyId)) {
            return JalaliDate::fromGregorian($date->year, $date->month, $date->day);
        }

        return [$date->year, $date->month, $date->day];
    }

    protected function periodKeyFor(CarbonInterface $date): ?string
    {
        if (! in_array($this->reset_frequency, [SequenceResetFrequency::YEARLY, SequenceResetFrequency::MONTHLY], true)) {
            return null;
        }

        [$year, $month] = static::calendarPartsFor($date, $this->company_id);

        return $this->reset_frequency === SequenceResetFrequency::YEARLY
            ? sprintf('%04d', $year)
            : sprintf('%04d-%02d', $year, $month);
    }

    protected function interpolate(?string $template, CarbonInterface $date): string
    {
        if (blank($template)) {
            return '';
        }

        if (! str_contains($template, '%(')) {
            return $template;
        }

        [$year, $month, $day] = static::calendarPartsFor($date, $this->company_id);

        return strtr($template, [
            '%(year)'  => sprintf('%04d', $year),
            '%(y)'     => sprintf('%02d', $year % 100),
            '%(month)' => sprintf('%02d', $month),
            '%(day)'   => sprintf('%02d', $day),
        ]);
    }
}

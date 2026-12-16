<?php

namespace Webkul\Support\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Webkul\Security\Models\User;
use Webkul\Support\Database\Factories\CurrencyRateFactory;

class CurrencyRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'rate',
        'currency_id',
        'creator_id',
        'company_id',
        'created_at',
    ];

    protected $casts = [
        'name' => 'date',
        'rate' => 'decimal:18',
    ];

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Digits kept for a stored rate: enough that a weak base currency survives, so a rate typed
     * as 1150000 rial per dollar is stored as 1/1150000 and comes back as 1150000 to the rial.
     */
    public const RATE_SCALE = 18;

    /**
     * A stored rate (units of this currency per one unit of the company currency) as a plain
     * decimal string, never in scientific notation.
     */
    public static function formatRate(float $rate): string
    {
        return static::trimZeros(number_format($rate, static::RATE_SCALE, '.', ''));
    }

    /**
     * A quoted rate (company currency per one unit of this currency, the way rates are
     * announced) as a plain decimal string.
     */
    public static function formatQuotedRate(float $quotedRate): string
    {
        return static::trimZeros(number_format(round($quotedRate, 6), 6, '.', ''));
    }

    protected static function trimZeros(string $number): string
    {
        return str_contains($number, '.') ? rtrim(rtrim($number, '0'), '.') : $number;
    }

    public function getInverseRateAttribute()
    {
        if ($this->rate == 0) {
            return null;
        }

        return 1 / $this->rate;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($currencyRate) {
            $currencyRate->creator_id ??= Auth::id();
        });
    }

    protected static function newFactory(): CurrencyRateFactory
    {
        return CurrencyRateFactory::new();
    }
}

<?php

namespace Webkul\Gamification\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Webkul\Gamification\Enums\GoalMetric;
use Webkul\Security\Models\User;
use Webkul\Support\Models\Company;

/**
 * The one shared goal of a sales team, or of a whole company when no team is set.
 */
class Goal extends Model
{
    protected $table = 'gamification_goals';

    protected $fillable = [
        'company_id',
        'team_id',
        'title',
        'metric',
        'target',
        'starts_on',
        'ends_on',
        'creator_id',
    ];

    protected $casts = [
        'metric'    => GoalMetric::class,
        'target'    => 'decimal:4',
        'starts_on' => 'date',
        'ends_on'   => 'date',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Goal $goal): void {
            $goal->creator_id ??= Auth::id();
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function scopeRunningOn(Builder $query, string $day): Builder
    {
        return $query->whereDate('starts_on', '<=', $day)->whereDate('ends_on', '>=', $day);
    }
}

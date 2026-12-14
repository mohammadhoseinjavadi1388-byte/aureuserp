<?php

namespace Webkul\Gamification\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Security\Models\User;
use Webkul\Support\Models\Company;

/**
 * One row of the points ledger. Rows are only ever added: an award is taken back
 * by a second row that points at it, never by editing or deleting it.
 *
 * An award that is given again after it was taken back is a new row with the next
 * cycle number. The database allows one reversal per award and one award per rule,
 * record, person and cycle, so two requests can never write the same row twice.
 *
 * The ledger carries no ownership or company scope on purpose, so a team total
 * reads the same for every viewer. Filter by company explicitly where it matters.
 */
class PointEntry extends Model
{
    protected $table = 'gamification_point_entries';

    protected $fillable = [
        'user_id',
        'company_id',
        'team_id',
        'rule',
        'points',
        'amount',
        'subject_table',
        'subject_id',
        'subject_label',
        'reverses_id',
        'cycle',
        'actor_id',
        'occurred_on',
        'meta',
    ];

    protected $casts = [
        'rule'        => PointRule::class,
        'points'      => 'integer',
        'cycle'       => 'integer',
        'amount'      => 'decimal:4',
        'occurred_on' => 'date',
        'meta'        => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_id');
    }

    /**
     * Awards that have not been taken back.
     */
    public function scopeStanding(Builder $query): Builder
    {
        return $query->whereNull('reverses_id')->whereDoesntHave('reversal');
    }

    public function scopeForSubject(Builder $query, PointRule $rule, Model $subject): Builder
    {
        return $query
            ->where('rule', $rule->value)
            ->where('subject_table', $subject->getTable())
            ->where('subject_id', $subject->getKey());
    }
}

<?php

namespace Webkul\Gamification\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Gamification\Enums\CommitmentStatus;
use Webkul\Security\Models\User;

/**
 * One of a person's (at most three) things for a day.
 */
class Commitment extends Model
{
    protected $table = 'gamification_commitments';

    protected $fillable = [
        'user_id',
        'company_id',
        'day',
        'position',
        'title',
        'source_table',
        'source_id',
        'status',
        'done_at',
        'is_verified',
        'carried_from_id',
    ];

    protected $casts = [
        'day'         => 'date',
        'position'    => 'integer',
        'status'      => CommitmentStatus::class,
        'done_at'     => 'datetime',
        'is_verified' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function carriedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'carried_from_id');
    }

    public function isDone(): bool
    {
        return $this->status === CommitmentStatus::Done;
    }
}

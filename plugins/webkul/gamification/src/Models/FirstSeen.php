<?php

namespace Webkul\Gamification\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Security\Models\User;

/**
 * What the game remembers about a task or an activity from the first time it saw it:
 * the earliest deadline the record ever had, and who made it.
 *
 * Both can be edited on the record itself by the person who would score. "On time" and
 * "given by someone else" are judged against this row, so an edit made just before
 * finishing changes nothing.
 */
class FirstSeen extends Model
{
    protected $table = 'gamification_first_seen';

    protected $fillable = [
        'subject_table',
        'subject_id',
        'deadline_on',
        'made_by_id',
    ];

    protected $casts = [
        'deadline_on' => 'date',
    ];

    public function madeBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'made_by_id');
    }

    public function scopeForSubject(Builder $query, Model $subject): Builder
    {
        return $query
            ->where('subject_table', $subject->getTable())
            ->where('subject_id', $subject->getKey());
    }
}

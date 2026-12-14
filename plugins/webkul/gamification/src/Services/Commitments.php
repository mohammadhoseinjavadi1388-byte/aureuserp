<?php

namespace Webkul\Gamification\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Webkul\Gamification\Enums\CommitmentStatus;
use Webkul\Gamification\Models\Commitment;
use Webkul\PluginManager\Package;
use Webkul\Project\Enums\TaskState;
use Webkul\Project\Models\Task;

/**
 * A person's things for a day: at most three, picked by the person themselves.
 *
 * Only today's list ever changes. A thing of a past day stays as that day left it,
 * so a day that was missed cannot turn into a kept day afterwards.
 */
class Commitments
{
    public const MAX_PER_DAY = 3;

    /**
     * The position column holds one unsigned byte.
     */
    protected const MAX_POSITION = 255;

    protected const LEFTOVER_LOOK_BACK_DAYS = 14;

    public function __construct(protected Clock $clock, protected DaysOff $daysOff) {}

    /**
     * @return Collection<int, Commitment>
     */
    public function forDay(int $userId, ?CarbonInterface $day = null): Collection
    {
        return Commitment::query()
            ->where('user_id', $userId)
            ->whereDate('day', ($day ?? $this->clock->today())->toDateString())
            ->whereIn('status', [CommitmentStatus::Open->value, CommitmentStatus::Done->value])
            ->orderBy('position')
            ->get();
    }

    /**
     * Put one more thing on today's list. Returns null when the title is blank, the list is
     * already full or the same ERP record is already on it.
     *
     * A thing that points at an ERP record the ERP already shows as finished is ticked at
     * once, as recorded by the system: that record will not report being finished again.
     */
    public function add(int $userId, string $title, ?string $sourceTable = null, ?int $sourceId = null, ?Commitment $carriedFrom = null): ?Commitment
    {
        $title = Str::trim($title);

        if ($title === '') {
            return null;
        }

        $today = $this->clock->today()->toDateString();

        return DB::transaction(function () use ($userId, $title, $sourceTable, $sourceId, $carriedFrom, $today): ?Commitment {
            $taken = $this->lockDay($userId, $today);

            if (! $this->hasRoomFor($taken, $sourceTable, $sourceId)) {
                return null;
            }

            $position = $this->freePosition($taken);

            if ($position === null) {
                return null;
            }

            $isFinished = $this->isSourceFinished($sourceTable, $sourceId);

            $commitment = Commitment::query()->create([
                'user_id'         => $userId,
                'company_id'      => $carriedFrom?->company_id,
                'day'             => $today,
                'position'        => $position,
                'title'           => mb_substr($title, 0, 255),
                'source_table'    => $sourceTable,
                'source_id'       => $sourceId,
                'status'          => $isFinished ? CommitmentStatus::Done : CommitmentStatus::Open,
                'done_at'         => $isFinished ? now() : null,
                'is_verified'     => $isFinished,
                'carried_from_id' => $carriedFrom?->getKey(),
            ]);

            if ($carriedFrom && $carriedFrom->status === CommitmentStatus::Open) {
                $carriedFrom->update(['status' => CommitmentStatus::Carried]);
            }

            return $commitment;
        });
    }

    /**
     * A tick by hand. It works on a thing that points at an ERP record too: a record that
     * was cancelled or deleted never reports being finished, and its thing must not be stuck.
     */
    public function complete(Commitment $commitment, bool $isVerified = false): void
    {
        if ($commitment->status !== CommitmentStatus::Open) {
            return;
        }

        $commitment->update([
            'status'      => CommitmentStatus::Done,
            'done_at'     => now(),
            'is_verified' => $isVerified,
        ]);
    }

    public function reopen(Commitment $commitment): void
    {
        if ($commitment->status !== CommitmentStatus::Done) {
            return;
        }

        $commitment->update([
            'status'      => CommitmentStatus::Open,
            'done_at'     => null,
            'is_verified' => false,
        ]);
    }

    /**
     * Take an unfinished thing off the list. A finished one stays: the day's record is not rewritten.
     */
    public function drop(Commitment $commitment): void
    {
        if ($commitment->status !== CommitmentStatus::Open) {
            return;
        }

        $commitment->update(['status' => CommitmentStatus::Dropped]);
    }

    /**
     * Put a thing that was taken off today's list back on it (the undo of drop()).
     * Returns false when it cannot come back: it is not a dropped thing of today, the list
     * is full again, or the same ERP record was put on the list in the meantime.
     */
    public function restore(Commitment $commitment): bool
    {
        $today = $this->clock->today()->toDateString();

        return DB::transaction(function () use ($commitment, $today): bool {
            $taken = $this->lockDay((int) $commitment->user_id, $today);
            $dropped = $taken->firstWhere('id', $commitment->getKey());

            if ($dropped === null || $dropped->status !== CommitmentStatus::Dropped) {
                return false;
            }

            if (! $this->hasRoomFor($taken, $dropped->source_table, $dropped->source_id)) {
                return false;
            }

            $isFinished = $this->isSourceFinished($dropped->source_table, $dropped->source_id);

            $dropped->update([
                'status'      => $isFinished ? CommitmentStatus::Done : CommitmentStatus::Open,
                'done_at'     => $isFinished ? now() : null,
                'is_verified' => $isFinished,
            ]);

            return true;
        });
    }

    /**
     * The ERP recorded that this record was finished: tick the open things on today's lists
     * that point at it. Things of earlier days are left as they are.
     */
    public function completeBySource(string $sourceTable, int $sourceId): void
    {
        Commitment::query()
            ->where('source_table', $sourceTable)
            ->where('source_id', $sourceId)
            ->where('status', CommitmentStatus::Open->value)
            ->whereDate('day', $this->clock->today()->toDateString())
            ->get()
            ->each(fn (Commitment $commitment) => $this->complete($commitment, isVerified: true));
    }

    /**
     * The ERP record went back to unfinished: untick what was ticked on its behalf, today only.
     */
    public function reopenBySource(string $sourceTable, int $sourceId): void
    {
        Commitment::query()
            ->where('source_table', $sourceTable)
            ->where('source_id', $sourceId)
            ->where('status', CommitmentStatus::Done->value)
            ->where('is_verified', true)
            ->whereDate('day', $this->clock->today()->toDateString())
            ->get()
            ->each(fn (Commitment $commitment) => $this->reopen($commitment));
    }

    /**
     * What was left unfinished on the person's last working day, offered again instead of silently lost.
     *
     * @return Collection<int, Commitment>
     */
    public function leftovers(int $userId): Collection
    {
        $today = $this->clock->today();

        return Commitment::query()
            ->where('user_id', $userId)
            ->where('status', CommitmentStatus::Open->value)
            ->whereDate('day', '<', $today->toDateString())
            ->whereDate('day', '>=', $this->previousWorkDayOf($userId, $today)->toDateString())
            ->orderBy('day')
            ->orderBy('position')
            ->get();
    }

    /**
     * Every row of the person's day, locked so two requests cannot both take the last place.
     *
     * @return Collection<int, Commitment>
     */
    protected function lockDay(int $userId, string $day): Collection
    {
        return Commitment::query()
            ->where('user_id', $userId)
            ->whereDate('day', $day)
            ->lockForUpdate()
            ->get();
    }

    /**
     * Whether the day's list can take one more thing, and does not already hold this ERP record.
     *
     * @param  Collection<int, Commitment>  $taken  every row of the day
     */
    protected function hasRoomFor(Collection $taken, ?string $sourceTable, ?int $sourceId): bool
    {
        $onTheList = $taken->whereIn('status', [CommitmentStatus::Open, CommitmentStatus::Done]);

        if ($onTheList->count() >= self::MAX_PER_DAY) {
            return false;
        }

        return $sourceTable === null
            || $onTheList->where('source_table', $sourceTable)->where('source_id', $sourceId)->isEmpty();
    }

    /**
     * A position no row of the day holds, removed things included: they keep theirs so an
     * undo can bring them back. When every position is taken, the thing that was removed
     * longest ago is deleted and its position used again; its undo is long gone.
     *
     * @param  Collection<int, Commitment>  $taken  every row of the day
     */
    protected function freePosition(Collection $taken): ?int
    {
        $free = collect(range(1, self::MAX_POSITION))->diff($taken->pluck('position'))->first();

        if ($free !== null) {
            return (int) $free;
        }

        $oldestDropped = $taken
            ->where('status', CommitmentStatus::Dropped)
            ->sortBy([['updated_at', 'asc'], ['id', 'asc']])
            ->first();

        if ($oldestDropped === null) {
            return null;
        }

        $oldestDropped->delete();

        return (int) $oldestDropped->position;
    }

    /**
     * Whether the ERP already shows the record behind a thing as finished.
     * Only a task carries that state. An activity is deleted when it is finished or cancelled,
     * so nothing can be read from it afterwards and the tick by hand is the way to close it.
     */
    protected function isSourceFinished(?string $sourceTable, ?int $sourceId): bool
    {
        if ($sourceTable === null || $sourceId === null || ! Package::isPluginInstalled('projects')) {
            return false;
        }

        if ($sourceTable !== (new Task)->getTable()) {
            return false;
        }

        return Task::query()
            ->withoutGlobalScopes()
            ->whereKey($sourceId)
            ->whereNull('deleted_at')
            ->where('state', TaskState::DONE->value)
            ->exists();
    }

    /**
     * The most recent day before the given one on which the person was expected to work:
     * weekly days off, approved leave and public holidays are stepped over.
     */
    protected function previousWorkDayOf(int $userId, CarbonImmutable $day): CarbonImmutable
    {
        $daysOff = $this->daysOff->forUser($userId, $day->subDays(self::LEFTOVER_LOOK_BACK_DAYS), $day->subDay());
        $cursor = $day;

        for ($step = 0; $step < self::LEFTOVER_LOOK_BACK_DAYS; $step++) {
            $cursor = $cursor->subDay();

            if ($this->clock->isWorkDay($cursor) && ! isset($daysOff[$cursor->toDateString()])) {
                return $cursor;
            }
        }

        return $cursor;
    }
}

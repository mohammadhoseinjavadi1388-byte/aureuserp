<?php

namespace Webkul\Gamification\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Gamification\Enums\CommitmentStatus;
use Webkul\Gamification\Models\Commitment;

/**
 * A person's things for a day: at most three, picked by the person themselves.
 */
class Commitments
{
    public const MAX_PER_DAY = 3;

    public function __construct(protected Clock $clock) {}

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
     * Put one more thing on today's list. Returns null when the list is already full
     * or the same ERP record is already on it.
     */
    public function add(int $userId, string $title, ?string $sourceTable = null, ?int $sourceId = null, ?Commitment $carriedFrom = null): ?Commitment
    {
        $title = trim($title);

        if ($title === '') {
            return null;
        }

        $today = $this->clock->today()->toDateString();

        return DB::transaction(function () use ($userId, $title, $sourceTable, $sourceId, $carriedFrom, $today): ?Commitment {
            $taken = Commitment::query()
                ->where('user_id', $userId)
                ->whereDate('day', $today)
                ->lockForUpdate()
                ->get();

            $onTheList = $taken->whereIn('status', [CommitmentStatus::Open, CommitmentStatus::Done]);

            if ($onTheList->count() >= self::MAX_PER_DAY) {
                return null;
            }

            if ($sourceTable !== null && $onTheList->where('source_table', $sourceTable)->where('source_id', $sourceId)->isNotEmpty()) {
                return null;
            }

            $freePosition = collect(range(1, 255))->diff($taken->pluck('position'))->first();

            $commitment = Commitment::query()->create([
                'user_id'         => $userId,
                'company_id'      => $carriedFrom?->company_id,
                'day'             => $today,
                'position'        => $freePosition,
                'title'           => mb_substr($title, 0, 255),
                'source_table'    => $sourceTable,
                'source_id'       => $sourceId,
                'status'          => CommitmentStatus::Open,
                'carried_from_id' => $carriedFrom?->getKey(),
            ]);

            if ($carriedFrom && $carriedFrom->status === CommitmentStatus::Open) {
                $carriedFrom->update(['status' => CommitmentStatus::Carried]);
            }

            return $commitment;
        });
    }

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
     * The ERP recorded that this record was finished: tick every open commitment that points at it.
     */
    public function completeBySource(string $sourceTable, int $sourceId): void
    {
        Commitment::query()
            ->where('source_table', $sourceTable)
            ->where('source_id', $sourceId)
            ->where('status', CommitmentStatus::Open->value)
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
     * What was left unfinished on the last working day, offered again instead of silently lost.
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
            ->whereDate('day', '>=', $this->clock->previousWorkDay($today)->toDateString())
            ->orderBy('day')
            ->orderBy('position')
            ->get();
    }
}

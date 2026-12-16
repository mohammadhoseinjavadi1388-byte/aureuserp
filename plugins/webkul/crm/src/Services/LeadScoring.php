<?php

namespace Webkul\Crm\Services;

use Illuminate\Support\Facades\DB;
use Webkul\Crm\Enums\LeadScoringVariable;
use Webkul\Crm\Models\Lead;
use Webkul\Crm\Models\Stage;
use Webkul\Crm\Models\Tag;
use Webkul\Crm\Settings\CRMSettings;
use Webkul\Sale\Models\Team;
use Webkul\Support\Models\Country;
use Webkul\Support\Models\State;
use Webkul\Support\Models\UTMSource;

class LeadScoring
{
    public const TOTAL = '__total';

    protected const SMOOTHING = 0.1;

    /**
     * Below this many won and this many lost records, what a record looks like says too little
     * about its odds: with two won leads that both had an e-mail address, every new lead with
     * one would look almost certain. Until then a record is scored on its stage alone.
     */
    public const MIN_HISTORY = 5;

    protected array $frequencies = [];

    protected static bool $refreshScheduled = false;

    public function enabledVariables(): array
    {
        return array_values(array_intersect(LeadScoringVariable::selectableValues(), (array) app(CRMSettings::class)->scoring_variables));
    }

    public function rebuild(): void
    {
        $startDate = app(CRMSettings::class)->scoring_start_date;
        $variables = $this->enabledVariables();
        $stages = Stage::query()->orderBy('sort')->get(['id', 'sort']);
        $counts = [];

        $add = function (int $teamId, string $variable, string $value, bool $won) use (&$counts): void {
            $key = $teamId.'|'.$variable.'|'.$value;
            $counts[$key] ??= [$teamId, $variable, $value, 0, 0];
            $counts[$key][$won ? 3 : 4]++;
        };

        Lead::query()
            ->withoutGlobalScopes()
            ->withTrashed()
            ->when(filled($startDate), fn ($query) => $query->whereDate('created_at', '>=', $startDate))
            ->where(fn ($query) => $query
                ->whereNotNull('deleted_at')
                ->orWhereHas('stage', fn ($query) => $query->where('is_won', true)))
            ->with(['stage', 'tags'])
            ->chunkById(500, function ($leads) use ($add, $stages, $variables): void {
                foreach ($leads as $lead) {
                    $won = ! $lead->trashed() && (bool) $lead->stage?->is_won;
                    $teamId = (int) $lead->team_id;

                    $add($teamId, self::TOTAL, '', $won);

                    foreach ($stages as $stage) {
                        if ($won
                            || ($lead->stage && $stage->sort <= $lead->stage->sort)) {
                            $add($teamId, LeadScoringVariable::STAGE->value, (string) $stage->id, $won);
                        }
                    }

                    foreach ($this->leadValues($lead, $variables) as [$variable, $value]) {
                        $add($teamId, $variable, $value, $won);
                    }
                }
            });

        DB::transaction(function () use ($counts): void {
            DB::table('crm_lead_scoring_frequencies')->delete();

            foreach (array_chunk(array_values($counts), 500) as $chunk) {
                DB::table('crm_lead_scoring_frequencies')->insert(array_map(fn (array $row): array => [
                    'team_id'    => $row[0] ?: null,
                    'variable'   => $row[1],
                    'value'      => $row[2],
                    'won_count'  => $row[3],
                    'lost_count' => $row[4],
                ], $chunk));
            }
        });

        $this->frequencies = [];
    }

    /**
     * The record's odds of being won, with the details that raised or lowered them. While the
     * history is shorter than MIN_HISTORY won and lost records (`limited`), the odds are the
     * share of past records at the record's stage that were won, smoothed so that a handful
     * of records never gives near-certain odds, and no details are used.
     *
     * @return array{probability: ?float, factors: list<array{variable: string, value: string, ratio: float}>, limited: bool, won: int, lost: int}
     */
    public function score(Lead $lead): array
    {
        $frequencies = $this->frequenciesFor($lead->team_id);

        [$totalWon, $totalLost] = $frequencies[self::TOTAL][''] ?? [0, 0];

        $history = ['won' => (int) $totalWon, 'lost' => (int) $totalLost];

        if ($totalWon + $totalLost <= 0) {
            return ['probability' => null, 'factors' => [], 'limited' => false, ...$history];
        }

        if ($totalWon < self::MIN_HISTORY
            || $totalLost < self::MIN_HISTORY) {
            [$stageWon, $stageLost] = $frequencies[LeadScoringVariable::STAGE->value][(string) $lead->stage_id] ?? [$totalWon, $totalLost];

            return [
                'probability' => min(round(100 * ($stageWon + 1) / ($stageWon + $stageLost + 2), 2), 99.99),
                'factors'     => [],
                'limited'     => true,
                ...$history,
            ];
        }

        $won = ($totalWon + 1) / ($totalWon + $totalLost + 2);
        $lost = 1 - $won;
        $factors = [];

        $values = [[LeadScoringVariable::STAGE->value, (string) $lead->stage_id], ...$this->leadValues($lead, $this->enabledVariables())];

        foreach ($values as [$variable, $value]) {
            if ($value === '') {
                continue;
            }

            [$wonCount, $lostCount] = $frequencies[$variable][$value] ?? [0, 0];

            if ($wonCount + $lostCount <= 0) {
                continue;
            }

            $wonShare = ($wonCount + self::SMOOTHING) / ($totalWon + self::SMOOTHING);
            $lostShare = ($lostCount + self::SMOOTHING) / ($totalLost + self::SMOOTHING);

            $won *= $wonShare;
            $lost *= $lostShare;

            $factors[] = ['variable' => $variable, 'value' => $value, 'ratio' => $wonShare / $lostShare];
        }

        $probability = $won + $lost > 0 ? round(100 * $won / ($won + $lost), 2) : 0.0;

        $probability = min($probability, 99.99);

        return ['probability' => $probability, 'factors' => $factors, 'limited' => false, ...$history];
    }

    public function explain(Lead $lead): array
    {
        $score = $this->score($lead);

        $factors = collect($score['factors']);

        return [
            'probability' => $score['probability'],
            'limited'     => $score['limited'],
            'won'         => $score['won'],
            'lost'        => $score['lost'],
            'team'        => $lead->team_id ? Team::query()->withTrashed()->whereKey($lead->team_id)->value('name') : null,
            'positives'   => $factors->where('ratio', '>', 1.05)->sortByDesc('ratio')->take(3)->map(fn (array $factor): string => $this->factorLabel($factor))->values()->all(),
            'negatives'   => $factors->where('ratio', '<', 0.95)->sortBy('ratio')->take(3)->map(fn (array $factor): string => $this->factorLabel($factor))->values()->all(),
        ];
    }

    public function refresh(Lead $lead): void
    {
        if ($lead->trashed()
            || $this->isWon($lead)) {
            return;
        }

        $automated = $this->score($lead)['probability'];

        $updates = ['automated_probability' => $automated];

        if ($lead->is_automated_probability
            && $automated !== null) {
            $updates['probability'] = $automated;
        }

        Lead::query()->withoutGlobalScopes()->whereKey($lead->getKey())->update($updates);

        $lead->forceFill($updates)->syncOriginalAttributes(array_keys($updates));
    }

    public function rescoreOpenLeads(?int $teamId = null): int
    {
        $count = 0;

        Lead::query()
            ->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereDoesntHave('stage', fn ($query) => $query->where('is_won', true))
            ->when($teamId, fn ($query) => $query->where('team_id', $teamId))
            ->with(['stage', 'tags'])
            ->chunkById(500, function ($leads) use (&$count): void {
                foreach ($leads as $lead) {
                    $this->refresh($lead);
                    $count++;
                }
            });

        return $count;
    }

    public function rebuildAndRescore(): int
    {
        $this->rebuild();

        $this->settleWonLeads();

        return $this->rescoreOpenLeads();
    }

    /**
     * A won record is certain: its automatic probability is 100, whatever an older
     * score wrote over it.
     */
    public function settleWonLeads(): int
    {
        return Lead::query()
            ->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('is_automated_probability', true)
            ->where('probability', '<>', 100)
            ->whereHas('stage', fn ($query) => $query->where('is_won', true))
            ->update(['probability' => 100]);
    }

    public static function scheduleRefresh(): void
    {
        if (static::$refreshScheduled) {
            return;
        }

        static::$refreshScheduled = true;

        DB::afterCommit(function (): void {
            static::$refreshScheduled = false;

            app(static::class)->rebuildAndRescore();
        });
    }

    /**
     * Reads the stage again when the loaded one is not the record's current stage,
     * so a stage change made in the same request is seen.
     */
    protected function isWon(Lead $lead): bool
    {
        if (! $lead->stage_id) {
            return false;
        }

        $stage = $lead->relationLoaded('stage') ? $lead->getRelation('stage') : null;

        if ($stage instanceof Stage
            && (int) $stage->getKey() === (int) $lead->stage_id) {
            return (bool) $stage->is_won;
        }

        return (bool) Stage::query()->whereKey($lead->stage_id)->value('is_won');
    }

    protected function leadValues(Lead $lead, array $variables): array
    {
        $values = [];

        foreach ($variables as $variable) {
            match (LeadScoringVariable::tryFrom($variable)) {
                LeadScoringVariable::PHONE => $values[] = [$variable, strlen((string) Lead::sanitizePhone($lead->phone)) >= 7 ? 'valid' : 'invalid'],
                LeadScoringVariable::EMAIL => $values[] = [$variable, filter_var((string) $lead->email, FILTER_VALIDATE_EMAIL) ? 'valid' : 'invalid'],
                LeadScoringVariable::TAGS  => array_push($values, ...$lead->tags->map(fn (Tag $tag): array => [$variable, (string) $tag->getKey()])->all()),
                default                    => filled($lead->{$variable}) ? $values[] = [$variable, (string) $lead->{$variable}] : null,
            };
        }

        return $values;
    }

    /**
     * The won and lost counts of the team, or of all teams together while the team's own
     * history is shorter than MIN_HISTORY won and lost records.
     */
    protected function frequenciesFor(?int $teamId): array
    {
        $key = (string) ($teamId ?? 0);

        if (isset($this->frequencies[$key])) {
            return $this->frequencies[$key];
        }

        $rows = DB::table('crm_lead_scoring_frequencies')
            ->when($teamId, fn ($query) => $query->where('team_id', $teamId), fn ($query) => $query->whereNull('team_id'))
            ->get();

        $teamTotals = $rows->where('variable', self::TOTAL);

        if ($teamTotals->sum('won_count') < self::MIN_HISTORY
            || $teamTotals->sum('lost_count') < self::MIN_HISTORY) {
            $rows = DB::table('crm_lead_scoring_frequencies')
                ->select('variable', 'value', DB::raw('SUM(won_count) as won_count'), DB::raw('SUM(lost_count) as lost_count'))
                ->groupBy('variable', 'value')
                ->get();
        }

        $frequencies = [];

        foreach ($rows as $row) {
            $frequencies[$row->variable][$row->value] = [(float) $row->won_count, (float) $row->lost_count];
        }

        return $this->frequencies[$key] = $frequencies;
    }

    protected function factorLabel(array $factor): string
    {
        return match (LeadScoringVariable::tryFrom($factor['variable'])) {
            LeadScoringVariable::STAGE   => __('crm::filament/lead-scoring.factors.stage', ['value' => Stage::query()->whereKey($factor['value'])->value('name') ?? '?']),
            LeadScoringVariable::PHONE   => $factor['value'] === 'valid' ? __('crm::filament/lead-scoring.factors.phone-valid') : __('crm::filament/lead-scoring.factors.phone-invalid'),
            LeadScoringVariable::EMAIL   => $factor['value'] === 'valid' ? __('crm::filament/lead-scoring.factors.email-valid') : __('crm::filament/lead-scoring.factors.email-invalid'),
            LeadScoringVariable::COUNTRY => __('crm::filament/lead-scoring.factors.country', ['value' => Country::query()->whereKey($factor['value'])->value('name') ?? '?']),
            LeadScoringVariable::STATE   => __('crm::filament/lead-scoring.factors.state', ['value' => State::query()->whereKey($factor['value'])->value('name') ?? '?']),
            LeadScoringVariable::SOURCE  => __('crm::filament/lead-scoring.factors.source', ['value' => UTMSource::query()->whereKey($factor['value'])->value('name') ?? '?']),
            LeadScoringVariable::TAGS    => __('crm::filament/lead-scoring.factors.tag', ['value' => Tag::query()->whereKey($factor['value'])->value('name') ?? '?']),
            default                      => $factor['variable'],
        };
    }
}

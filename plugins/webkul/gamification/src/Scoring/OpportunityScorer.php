<?php

namespace Webkul\Gamification\Scoring;

use Webkul\Crm\Models\Lead;
use Webkul\Crm\Models\Stage;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Services\Ledger;

/**
 * "Won" is a stage a salesperson sets by hand, so it scores little and is capped per day.
 * The money only counts toward a team goal once an invoice is paid.
 */
class OpportunityScorer
{
    public function __construct(protected Ledger $ledger) {}

    public function sync(Lead $lead): void
    {
        $isWon = ! $lead->trashed()
            && $lead->stage_id
            && Stage::query()->whereKey($lead->stage_id)->where('is_won', true)->exists();

        if (! $isWon) {
            $this->ledger->reverse(PointRule::OpportunityWon, $lead);

            return;
        }

        if (! $lead->user_id) {
            return;
        }

        $this->ledger->award(PointRule::OpportunityWon, $lead, (int) $lead->user_id, [
            'amount'  => $lead->getRawOriginal('expected_revenue'),
            'team_id' => $lead->team_id ? (int) $lead->team_id : null,
            'label'   => $lead->name,
        ]);
    }
}

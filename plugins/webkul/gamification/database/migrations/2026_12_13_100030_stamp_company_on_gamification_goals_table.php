<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Give every goal that has no company the company it belongs to: its team's company,
     * else its maker's default company, else the only company when there is just one.
     * A goal that still has no company after this is shown to nobody until it is saved again.
     */
    public function up(): void
    {
        $hasTeams = Schema::hasTable('sales_teams');

        $companyIds = DB::table('companies')->whereNull('deleted_at')->limit(2)->pluck('id');
        $onlyCompanyId = $companyIds->count() === 1 ? (int) $companyIds->first() : null;

        $goals = DB::table('gamification_goals')
            ->whereNull('company_id')
            ->get(['id', 'team_id', 'creator_id']);

        foreach ($goals as $goal) {
            $companyId = null;

            if ($goal->team_id && $hasTeams) {
                $companyId = DB::table('sales_teams')->where('id', $goal->team_id)->value('company_id');
            }

            if (! $companyId && $goal->creator_id) {
                $companyId = DB::table('users')->where('id', $goal->creator_id)->value('default_company_id');
            }

            $companyId = $companyId ?: $onlyCompanyId;

            if (! $companyId) {
                continue;
            }

            DB::table('gamification_goals')
                ->where('id', $goal->id)
                ->whereNull('company_id')
                ->update(['company_id' => (int) $companyId]);
        }
    }

    /**
     * The company of a goal is kept: which goals had none before is not known any more.
     */
    public function down(): void {}
};

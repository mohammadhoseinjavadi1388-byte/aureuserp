<?php

namespace Webkul\Gamification\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Webkul\Gamification\Enums\GoalMetric;
use Webkul\PluginManager\Package;
use Webkul\Sale\Models\Team;
use Webkul\Security\Models\User;
use Webkul\Support\Models\Company;
use Webkul\Support\Services\CompanyContext;
use Webkul\Support\Traits\BelongsToCompany;

/**
 * The one shared goal of a sales team, or of a whole company when no team is set.
 *
 * Every goal belongs to one company: its team's company, or else the company its maker
 * was working in when it was made. It is listed, shown and measured for that company only.
 */
class Goal extends Model
{
    use BelongsToCompany;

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

        static::saving(function (Goal $goal): void {
            if (! $goal->exists) {
                $goal->creator_id ??= Auth::id();
            }

            $goal->stampCompany();
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * The sales team of a team goal. Only read where the sales plugin is installed.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function scopeRunningOn(Builder $query, string $day): Builder
    {
        return $query->whereDate('starts_on', '<=', $day)->whereDate('ends_on', '>=', $day);
    }

    /**
     * A team goal follows its team's company. A goal without a team keeps the company
     * it has; a new one takes the company its maker is working in.
     */
    protected function stampCompany(): void
    {
        if ($this->team_id && ($this->isDirty('team_id') || ! $this->company_id)) {
            $this->company_id = static::companyOfTeam((int) $this->team_id) ?? $this->company_id;
        }

        $this->company_id ??= static::companyOfMaker($this->creator_id);
    }

    protected static function companyOfTeam(int $teamId): ?int
    {
        if (! Package::isPluginInstalled('sales')) {
            return null;
        }

        $companyId = Team::query()->withoutGlobalScopes()->whereKey($teamId)->value('company_id');

        return $companyId ? (int) $companyId : null;
    }

    /**
     * The company that is active for the person signed in. With nobody signed in (a script,
     * a seeder) it is the maker's default company, or the only company when there is just one.
     */
    protected static function companyOfMaker(?int $creatorId): ?int
    {
        $activeId = app(CompanyContext::class)->currentId();

        if ($activeId) {
            return (int) $activeId;
        }

        $defaultId = $creatorId ? User::query()->whereKey($creatorId)->value('default_company_id') : null;

        if ($defaultId) {
            return (int) $defaultId;
        }

        $companyIds = Company::query()->withoutGlobalScopes()->whereNull('deleted_at')->limit(2)->pluck('id');

        return $companyIds->count() === 1 ? (int) $companyIds->first() : null;
    }
}

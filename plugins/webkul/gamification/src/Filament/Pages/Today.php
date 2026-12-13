<?php

namespace Webkul\Gamification\Filament\Pages;

use App\Support\JalaliDate;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Webkul\Gamification\Enums\CommitmentStatus;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Models\Commitment;
use Webkul\Gamification\Models\PointEntry;
use Webkul\Gamification\Services\Clock;
use Webkul\Gamification\Services\Commitments;
use Webkul\Gamification\Services\Goals;
use Webkul\Gamification\Services\Ledger;
use Webkul\Gamification\Services\Progress;
use Webkul\Gamification\Services\Suggestions;
use Webkul\Gamification\Settings\GamificationSettings;
use Webkul\Support\Enums\NavigationGroup;

/**
 * The page a person lands on: their three things for today, their own progress,
 * and the one goal they share with their team. Nobody is ranked against anybody.
 */
class Today extends Page
{
    use HasPageShield;

    protected static ?string $slug = 'today';

    protected string $view = 'gamification::filament.pages.today';

    protected static ?int $navigationSort = -100;

    public string $newTitle = '';

    protected static function getPagePermission(): ?string
    {
        return 'page_gamification_today';
    }

    public static function getNavigationLabel(): string
    {
        return __('gamification::filament/pages/today.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Dashboard;
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public function getTitle(): string
    {
        return __('gamification::filament/pages/today.title');
    }

    public function getHeading(): string
    {
        return __('gamification::filament/pages/today.heading', ['name' => Auth::user()?->name]);
    }

    public function getSubheading(): ?string
    {
        return $this->formatDay(app(Clock::class)->today(), withWeekday: true);
    }

    public function addCommitment(): void
    {
        $title = trim($this->newTitle);

        if ($title === '') {
            return;
        }

        $added = app(Commitments::class)->add((int) Auth::id(), $title);

        if (! $added) {
            $this->notifyListIsFull();

            return;
        }

        $this->newTitle = '';
    }

    /**
     * The key is looked up in the person's own suggestions, so a made-up key adds nothing.
     */
    public function pickSuggestion(string $key): void
    {
        $userId = (int) Auth::id();
        $commitments = app(Commitments::class);

        $suggestion = app(Suggestions::class)
            ->for($userId, $commitments->forDay($userId))
            ->firstWhere('key', $key);

        if (! $suggestion) {
            return;
        }

        $carriedFrom = $suggestion['carried_from_id']
            ? Commitment::query()->where('user_id', $userId)->find($suggestion['carried_from_id'])
            : null;

        $added = $commitments->add($userId, $suggestion['title'], $suggestion['source_table'], $suggestion['source_id'], $carriedFrom);

        if (! $added) {
            $this->notifyListIsFull();
        }
    }

    public function toggleCommitment(int $id): void
    {
        $commitment = $this->findOwn($id);

        if (! $commitment) {
            return;
        }

        $commitment->isDone()
            ? app(Commitments::class)->reopen($commitment)
            : app(Commitments::class)->complete($commitment);
    }

    /**
     * No confirm dialog for a slip that can be undone: the toast carries the way back.
     */
    public function dropCommitment(int $id): void
    {
        $commitment = $this->findOwn($id);

        if (! $commitment || $commitment->status !== CommitmentStatus::Open) {
            return;
        }

        app(Commitments::class)->drop($commitment);

        Notification::make()
            ->title(__('gamification::filament/pages/today.notifications.dropped.title'))
            ->body($commitment->title)
            ->actions([
                Action::make('restore')
                    ->label(__('gamification::filament/pages/today.notifications.dropped.undo'))
                    ->button()
                    ->dispatch('gamification-restore-commitment', ['id' => $commitment->getKey()])
                    ->close(),
            ])
            ->send();
    }

    public function restoreCommitment(int $id): void
    {
        $userId = (int) Auth::id();

        $commitment = Commitment::query()
            ->where('user_id', $userId)
            ->where('status', CommitmentStatus::Dropped->value)
            ->whereDate('day', app(Clock::class)->today()->toDateString())
            ->find($id);

        if (! $commitment) {
            return;
        }

        if (app(Commitments::class)->forDay($userId)->count() >= Commitments::MAX_PER_DAY) {
            $this->notifyListIsFull();

            return;
        }

        $commitment->update(['status' => CommitmentStatus::Open]);
    }

    /**
     * @return array<string, string>
     */
    protected function getListeners(): array
    {
        return [
            'gamification-restore-commitment' => 'restoreCommitment',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $userId = (int) Auth::id();
        $clock = app(Clock::class);
        $progress = app(Progress::class);
        $suggestions = app(Suggestions::class);

        $commitments = app(Commitments::class)->forDay($userId);
        $today = $clock->today();
        $total = $progress->totalPoints($userId);

        return [
            'commitments'  => $commitments->map(fn (Commitment $commitment): array => [
                'id'          => $commitment->getKey(),
                'title'       => $commitment->title,
                'is_done'     => $commitment->isDone(),
                'is_verified' => $commitment->is_verified,
                'is_linked'   => $commitment->source_table !== null,
                'url'         => $suggestions->urlFor($commitment->source_table, $commitment->source_id),
            ]),
            'doneCount'    => $commitments->filter->isDone()->count(),
            'capacity'     => Commitments::MAX_PER_DAY,
            'isFull'       => $commitments->count() >= Commitments::MAX_PER_DAY,
            'suggestions'  => $suggestions->for($userId, $commitments)->map(fn (array $suggestion): array => $suggestion + [
                'due_label' => $this->dueLabel($suggestion, $today),
            ]),
            'streak'       => $this->streakForView($progress->streak($userId)),
            'level'        => $progress->level($total),
            'pointsToday'  => $progress->pointsBetween($userId, $today, $today),
            'goal'         => $this->goalForView($userId),
            'entries'      => $this->recentEntries($userId),
            'rules'        => $this->rulesForView(),
        ];
    }

    protected function findOwn(int $id): ?Commitment
    {
        return Commitment::query()
            ->where('user_id', (int) Auth::id())
            ->whereDate('day', app(Clock::class)->today()->toDateString())
            ->find($id);
    }

    protected function notifyListIsFull(): void
    {
        Notification::make()
            ->warning()
            ->title(__('gamification::filament/pages/today.notifications.full.title', ['count' => Commitments::MAX_PER_DAY]))
            ->body(__('gamification::filament/pages/today.notifications.full.body'))
            ->send();
    }

    /**
     * @param  array<string, mixed>  $suggestion
     */
    protected function dueLabel(array $suggestion, CarbonImmutable $today): ?string
    {
        if ($suggestion['kind'] === 'leftover') {
            return __('gamification::filament/pages/today.suggestions.due.leftover');
        }

        if ($suggestion['due'] === null) {
            return null;
        }

        $due = CarbonImmutable::parse($suggestion['due'], $today->timezone);
        $days = (int) $due->diffInDays($today);

        return match (true) {
            $due->equalTo($today)     => __('gamification::filament/pages/today.suggestions.due.today'),
            $due->greaterThan($today) => __('gamification::filament/pages/today.suggestions.due.tomorrow'),
            default                   => trans_choice('gamification::filament/pages/today.suggestions.due.late', $days, ['count' => $days]),
        };
    }

    /**
     * @param  array<string, mixed>  $streak
     * @return array<string, mixed>
     */
    protected function streakForView(array $streak): array
    {
        $streak['week'] = array_map(function (array $day): array {
            $date = CarbonImmutable::parse($day['date']);

            return $day + [
                'letter' => __('gamification::filament/pages/today.streak.weekdays.'.$date->dayOfWeek),
                'label'  => $this->formatDay($date).' — '.__('gamification::filament/pages/today.streak.states.'.$day['state']),
            ];
        }, $streak['week']);

        return $streak;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function goalForView(int $userId): ?array
    {
        $goals = app(Goals::class);
        $goal = $goals->currentFor($userId, Auth::user()?->default_company_id);

        if (! $goal) {
            return null;
        }

        $progress = $goals->progress($goal, $userId);
        $showsNumbers = ! $goal->metric->isMoney() || settings(GamificationSettings::class)->show_goal_amounts;

        return $progress + [
            'title'         => $goal->title,
            'metric'        => $goal->metric->getLabel(),
            'shows_numbers' => $showsNumbers,
            'value_label'   => $showsNumbers ? number_format($progress['value']) : null,
            'target_label'  => $showsNumbers ? number_format($progress['target']) : null,
            'share_label'   => $showsNumbers ? number_format($progress['my_share']) : null,
            'share_percent' => $progress['target'] > 0 ? (int) floor(max(0, $progress['my_share']) * 100 / $progress['target']) : 0,
            'is_behind'     => ! $progress['is_reached'] && $progress['percent'] < $progress['expected_percent'],
            'ends_on'       => $this->formatDay(CarbonImmutable::parse($goal->ends_on->toDateString())),
        ];
    }

    /**
     * @return Collection<int, array{label: string, subject: string|null, points: int, note: string|null, day: string}>
     */
    protected function recentEntries(int $userId): Collection
    {
        return PointEntry::query()
            ->where('user_id', $userId)
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (PointEntry $entry): array => [
                'label'   => $entry->rule->getLabel(),
                'subject' => $entry->subject_label,
                'points'  => (int) $entry->points,
                'note'    => match (true) {
                    $entry->reverses_id !== null                                              => __('gamification::filament/pages/today.entries.notes.reversed'),
                    ($entry->meta['withheld'] ?? null) === Ledger::WITHHELD_SELF_RECORDED => __('gamification::filament/pages/today.entries.notes.self-recorded'),
                    ($entry->meta['withheld'] ?? null) === Ledger::WITHHELD_DAILY_CAP     => __('gamification::filament/pages/today.entries.notes.daily-cap'),
                    default                                                                   => null,
                },
                'day'     => $this->formatDay(CarbonImmutable::parse($entry->occurred_on->toDateString())),
            ]);
    }

    /**
     * @return array<int, array{label: string, points: int}>
     */
    protected function rulesForView(): array
    {
        $settings = settings(GamificationSettings::class);

        return collect(PointRule::cases())
            ->map(fn (PointRule $rule): array => [
                'label'  => $rule->getLabel(),
                'points' => (int) $settings->{$rule->pointsSetting()},
            ])
            ->filter(fn (array $rule): bool => $rule['points'] > 0)
            ->values()
            ->all();
    }

    /**
     * Persian readers get the Jalali calendar; digits stay Latin and the font draws them in Persian.
     */
    protected function formatDay(CarbonImmutable $day, bool $withWeekday = false): string
    {
        $format = $withWeekday ? 'l j F Y' : 'j F';

        if (class_exists(JalaliDate::class) && JalaliDate::isActive()) {
            return JalaliDate::format($day, $format);
        }

        return $day->translatedFormat($format);
    }
}

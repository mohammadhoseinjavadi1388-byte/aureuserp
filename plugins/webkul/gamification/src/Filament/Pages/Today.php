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
use Illuminate\Support\Str;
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

    /**
     * Str::trim() also strips the half-space, no-break and other invisible characters at the ends,
     * so a title that is only those is refused instead of becoming an empty-looking thing.
     */
    public function addCommitment(): void
    {
        $title = Str::trim($this->newTitle);

        if ($title === '') {
            $this->newTitle = '';

            return;
        }

        $added = app(Commitments::class)->add((int) Auth::id(), $title);

        if (! $added) {
            $this->notifyListIsFull();

            return;
        }

        $this->newTitle = '';
        $this->returnFocusToList();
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

            return;
        }

        $this->returnFocusToList();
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
     * A notification body is printed as HTML, and a title may come from someone else's task,
     * so titleForNotice() escapes it: the toast shows exactly the text of the title.
     */
    public function dropCommitment(int $id): void
    {
        $commitment = $this->findOwn($id);

        if (! $commitment || $commitment->status !== CommitmentStatus::Open) {
            return;
        }

        app(Commitments::class)->drop($commitment);

        $this->returnFocusToList();

        Notification::make()
            ->title(__('gamification::filament/pages/today.notifications.dropped.title'))
            ->body($this->titleForNotice($commitment->title))
            ->actions([
                Action::make('restore')
                    ->label(__('gamification::filament/pages/today.notifications.dropped.undo'))
                    ->button()
                    ->dispatch('gamification-restore-commitment', ['id' => $commitment->getKey()])
                    ->close(),
            ])
            ->send();
    }

    /**
     * The undo of dropCommitment(). Commitments::restore() makes the same checks as adding,
     * under the same lock: the list must have room, and the same ERP record may not be on it twice.
     */
    public function restoreCommitment(int $id): void
    {
        $userId = (int) Auth::id();
        $commitments = app(Commitments::class);

        $commitment = Commitment::query()
            ->where('user_id', $userId)
            ->where('status', CommitmentStatus::Dropped->value)
            ->whereDate('day', app(Clock::class)->today()->toDateString())
            ->find($id);

        if (! $commitment) {
            return;
        }

        $this->returnFocusToList();

        if ($commitments->restore($commitment)) {
            return;
        }

        if ($commitments->forDay($userId)->count() >= Commitments::MAX_PER_DAY) {
            $this->notifyListIsFull();

            return;
        }

        Notification::make()
            ->warning()
            ->title(__('gamification::filament/pages/today.notifications.already.title'))
            ->body($this->titleForNotice($commitment->title))
            ->send();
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
        $pointsToday = $progress->pointsBetween($userId, $today, $today);
        $rules = $this->rulesForView();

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
            'pointsToday'  => $pointsToday === 0 ? null : $this->isolated(sprintf('%+d', $pointsToday)),
            'goal'         => $this->goalForView($userId),
            'entries'      => $this->recentEntries($userId),
            'rules'        => $rules,
            'waitMinutes'  => $this->waitMinutesForView($rules),
        ];
    }

    protected function findOwn(int $id): ?Commitment
    {
        return Commitment::query()
            ->where('user_id', (int) Auth::id())
            ->whereDate('day', app(Clock::class)->today()->toDateString())
            ->find($id);
    }

    /**
     * The control that had focus (the remove or pick button, the toast's Undo button, or the add
     * field once the list is full) is gone after the update, which would leave focus on the page
     * body. It goes back to the add field, or to the list heading when the list is full. On a
     * touch screen it goes to the heading: focusing the field there would open the on-screen
     * keyboard nobody asked for. Focus that is still on the page (the add field after an add)
     * is left where it is. The expression runs in the browser after Livewire applied the update.
     */
    protected function returnFocusToList(): void
    {
        $this->js(<<<'JS'
            (! document.activeElement || document.activeElement === document.body || document.activeElement.closest('.fi-no-notification')) && ((window.matchMedia('(pointer: coarse)').matches ? null : document.getElementById('today-new-title')) ?? document.getElementById('today-three-title'))?.focus()
            JS);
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
     * With fewer than Goals::SMALLEST_GROUP_FOR_NUMBERS people credited in the goal, the team
     * total minus one's own part (or one's part as a share of a known target) is a colleague's
     * exact result. Then only the team's percentage is shown: no total, no target, no own part.
     *
     * @return array<string, mixed>|null
     */
    protected function goalForView(int $userId): ?array
    {
        $goals = app(Goals::class);
        $goal = $goals->currentFor($userId);

        if (! $goal) {
            return null;
        }

        $progress = $goals->progress($goal, $userId);
        $showsShare = ! $progress['is_small_group'];
        $showsNumbers = $showsShare && (! $goal->metric->isMoney() || settings(GamificationSettings::class)->show_goal_amounts);

        return $progress + [
            'title'         => $goal->title,
            'metric'        => $goal->metric->getLabel(),
            'shows_share'   => $showsShare,
            'shows_numbers' => $showsNumbers,
            'value_label'   => $showsNumbers ? number_format($progress['value']) : null,
            'target_label'  => $showsNumbers ? number_format($progress['target']) : null,
            'share_label'   => $showsNumbers ? number_format($progress['my_share']) : null,
            'share_percent' => $showsShare && $progress['target'] > 0 ? (int) floor(max(0, $progress['my_share']) * 100 / $progress['target']) : null,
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
                    ($entry->meta['withheld'] ?? null) === Ledger::WITHHELD_SHARE_USED    => __('gamification::filament/pages/today.entries.notes.share-used'),
                    default                                                                   => null,
                },
                'day'     => $this->formatDay(CarbonImmutable::parse($entry->occurred_on->toDateString())),
            ]);
    }

    /**
     * The rules as the engine applies them: each rule's points, the sentence that says exactly
     * when it scores, and its daily limit when it has one. Rules set to 0 points are left out.
     *
     * @return array<int, array{rule: PointRule, label: string, help: string, points: int, daily_cap: int|null}>
     */
    protected function rulesForView(): array
    {
        $settings = settings(GamificationSettings::class);

        return collect(PointRule::cases())
            ->map(fn (PointRule $rule): array => [
                'rule'      => $rule,
                'label'     => $rule->getLabel(),
                'help'      => $rule->getHelp(),
                'points'    => (int) $settings->{$rule->pointsSetting()},
                'daily_cap' => $rule->dailyCapSetting() === null ? null : (int) $settings->{$rule->dailyCapSetting()},
            ])
            ->filter(fn (array $rule): bool => $rule['points'] > 0)
            ->values()
            ->all();
    }

    /**
     * The waiting time the task and activity rules speak of, shown only while one of them scores.
     *
     * @param  array<int, array{rule: PointRule}>  $rules
     */
    protected function waitMinutesForView(array $rules): ?int
    {
        $usesWaitingTime = collect($rules)->contains(
            fn (array $rule): bool => in_array($rule['rule'], [PointRule::TaskDone, PointRule::ActivityDone], true),
        );

        return $usesWaitingTime ? (int) settings(GamificationSettings::class)->self_made_delay_minutes : null;
    }

    /**
     * A title for a notification body: escaped, because the body is printed as HTML, and wrapped
     * in a first-strong isolate, so a Latin title keeps its closing full stop at its own end
     * inside the right-to-left toast.
     */
    protected function titleForNotice(string $title): string
    {
        return "\u{2068}".e($title)."\u{2069}";
    }

    /**
     * Wraps a value in a left-to-right isolate, so a signed number such as +40 keeps its sign
     * in front of the digits inside a right-to-left sentence.
     */
    protected function isolated(string $value): string
    {
        return "\u{2066}".$value."\u{2069}";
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

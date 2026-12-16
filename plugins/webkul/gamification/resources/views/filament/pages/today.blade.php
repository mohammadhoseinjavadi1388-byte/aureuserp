<x-filament-panels::page>
    <div class="bridge-today">
        {{-- One calm card: today's three things first, everything else one step deeper. --}}
        <section class="bridge-today__card" aria-labelledby="today-three-title">
            <header class="bridge-today__card-head">
                <div class="bridge-today__head-text">
                    <h2 id="today-three-title" class="bridge-today__title" tabindex="-1">
                        {{ __('gamification::filament/pages/today.three.title') }}
                    </h2>

                    <p class="bridge-today__hint">
                        {{ __('gamification::filament/pages/today.three.state.'.$dayState) }}
                    </p>
                </div>

                <div
                    class="bridge-today__pips"
                    role="img"
                    aria-label="{{ __('gamification::filament/pages/today.three.progress', ['done' => $doneCount, 'total' => $capacity]) }}"
                >
                    @for ($slot = 1; $slot <= $capacity; $slot++)
                        <span @class(['bridge-today__pip', 'is-done' => $slot <= $doneCount])></span>
                    @endfor

                    <span class="bridge-today__pips-text" aria-hidden="true">
                        {{ __('gamification::filament/pages/today.three.progress', ['done' => $doneCount, 'total' => $capacity]) }}
                    </span>
                </div>
            </header>

            {{-- The last seven days, always in view, with the chain and the level in one quiet line --}}
            <div class="bridge-today__week-row">
                <ol class="bridge-today__week" aria-label="{{ __('gamification::filament/pages/today.streak.week') }}">
                    @foreach ($streak['week'] as $day)
                        <li
                            @class(['bridge-today__day', 'is-today' => $loop->last])
                            title="{{ $day['label'] }}"
                            @if ($loop->last) aria-current="date" @endif
                        >
                            <span class="bridge-today__dot is-{{ $day['state'] }}" role="img" aria-label="{{ $day['label'] }}"></span>
                            <span class="bridge-today__day-letter" aria-hidden="true">{{ $day['letter'] }}</span>
                        </li>
                    @endforeach
                </ol>

                <p class="bridge-today__week-line">
                    {{ __('gamification::filament/pages/today.streak.line', [
                        'chain' => trans_choice('gamification::filament/pages/today.streak.days', $streak['days'], ['count' => $streak['days']]),
                        'level' => $level['level'],
                    ]) }}
                </p>
            </div>

            <ul class="bridge-today__list">
                @foreach ($commitments as $commitment)
                    <li
                        wire:key="commitment-{{ $commitment['id'] }}"
                        @class(['bridge-today__item', 'is-done' => $commitment['is_done']])
                    >
                        <label class="bridge-today__check">
                            <input
                                type="checkbox"
                                class="fi-checkbox-input"
                                wire:click="toggleCommitment({{ $commitment['id'] }})"
                                @checked($commitment['is_done'])
                            />

                            <span class="bridge-today__item-title"><bdi>{{ $commitment['title'] }}</bdi></span>
                        </label>

                        <div class="bridge-today__item-meta">
                            @if ($commitment['is_verified'])
                                <span class="bridge-today__chip">
                                    {{ __('gamification::filament/pages/today.three.verified') }}
                                </span>
                            @endif

                            @if ($commitment['url'])
                                <a href="{{ $commitment['url'] }}" class="bridge-today__link">
                                    <span>{{ __('gamification::filament/pages/today.three.open') }}</span>
                                    <x-filament::icon icon="heroicon-m-arrow-up-right" class="bridge-today__link-icon" />
                                </a>
                            @endif

                            @unless ($commitment['is_done'])
                                <button
                                    type="button"
                                    class="bridge-today__icon-btn"
                                    wire:click="dropCommitment({{ $commitment['id'] }})"
                                    aria-label="{{ __('gamification::filament/pages/today.three.remove', ['title' => $commitment['title']]) }}"
                                    title="{{ __('gamification::filament/pages/today.three.remove', ['title' => $commitment['title']]) }}"
                                >
                                    <x-filament::icon icon="heroicon-m-x-mark" class="bridge-today__icon" />
                                </button>
                            @endunless
                        </div>
                    </li>
                @endforeach

                {{-- The add row keeps one key whatever its position, so the field keeps focus after an add. --}}
                @for ($slot = $commitments->count() + 1; $slot <= $capacity; $slot++)
                    <li
                        class="bridge-today__item is-empty"
                        wire:key="{{ $slot === $commitments->count() + 1 ? 'today-add' : 'empty-'.$slot }}"
                    >
                        @if ($slot === $commitments->count() + 1)
                            <form wire:submit="addCommitment" class="bridge-today__add">
                                <label for="today-new-title" class="sr-only">
                                    {{ __('gamification::filament/pages/today.three.add-label') }}
                                </label>

                                <input
                                    id="today-new-title"
                                    type="text"
                                    class="bridge-today__input"
                                    wire:model="newTitle"
                                    maxlength="255"
                                    autocomplete="off"
                                    placeholder="{{ __('gamification::filament/pages/today.three.placeholder') }}"
                                />

                                <x-filament::button type="submit" size="sm">
                                    {{ __('gamification::filament/pages/today.three.add') }}
                                </x-filament::button>
                            </form>
                        @else
                            <span class="bridge-today__slot" aria-hidden="true"></span>
                        @endif
                    </li>
                @endfor
            </ul>

            @if ($isFull && $doneCount < $capacity)
                <p class="bridge-today__hint">
                    {{ __('gamification::filament/pages/today.suggestions.full') }}
                </p>
            @elseif (! $isFull && $suggestions->isNotEmpty())
                <div class="bridge-today__suggestions">
                    <h3 class="bridge-today__subtitle">
                        {{ __('gamification::filament/pages/today.suggestions.title') }}
                    </h3>

                    <ul class="bridge-today__suggestion-list">
                        @foreach ($suggestions as $suggestion)
                            <li class="bridge-today__suggestion" wire:key="suggestion-{{ $suggestion['key'] }}">
                                <div class="bridge-today__suggestion-text">
                                    <span class="bridge-today__suggestion-title"><bdi>{{ $suggestion['title'] }}</bdi></span>

                                    <span class="bridge-today__suggestion-context">
                                        {{ __('gamification::filament/pages/today.suggestions.kinds.'.$suggestion['kind']) }}@if ($suggestion['context']) · <bdi>{{ $suggestion['context'] }}</bdi>@endif
                                    </span>
                                </div>

                                @if ($suggestion['due_label'])
                                    <span @class(['bridge-today__due', 'is-late' => $suggestion['is_overdue']])>
                                        {{ $suggestion['due_label'] }}
                                    </span>
                                @endif

                                <button
                                    type="button"
                                    class="bridge-today__pick"
                                    wire:click="pickSuggestion(@js($suggestion['key']))"
                                    aria-label="{{ __('gamification::filament/pages/today.suggestions.pick', ['title' => $suggestion['title']]) }}"
                                >
                                    <span>{{ __('gamification::filament/pages/today.suggestions.add') }}</span>
                                    <x-filament::icon icon="heroicon-m-plus" class="bridge-today__icon" />
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bridge-today__rows">
                {{--
                    The chain, the level, where the points came from and the rules. A native disclosure:
                    keyboard and screen readers work without script. wire:ignore.self keeps it open or
                    closed across Livewire updates while its content still updates.
                --}}
                <details class="bridge-today__details" wire:key="today-more" wire:ignore.self>
                    <summary class="bridge-today__summary">
                        <span class="bridge-today__summary-label">{{ __('gamification::filament/pages/today.more.title') }}</span>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="bridge-today__chevron" />
                    </summary>

                    <div class="bridge-today__more">
                        <section class="bridge-today__block" aria-labelledby="today-streak-title">
                            <div class="bridge-today__block-head">
                                <h3 id="today-streak-title" class="bridge-today__subtitle">
                                    {{ __('gamification::filament/pages/today.streak.title') }}
                                </h3>

                                <span class="bridge-today__figure">
                                    {{ trans_choice('gamification::filament/pages/today.streak.days', $streak['days'], ['count' => $streak['days']]) }}
                                </span>
                            </div>

                            <p class="bridge-today__hint">
                                {{ match (true) {
                                    $streak['is_kept_today']  => __('gamification::filament/pages/today.streak.kept-today'),
                                    ! $streak['is_work_day']  => __('gamification::filament/pages/today.streak.day-off'),
                                    default                   => __('gamification::filament/pages/today.streak.open-today'),
                                } }}
                                {{ trans_choice('gamification::filament/pages/today.streak.forgiveness', $streak['forgiveness_left'], ['count' => $streak['forgiveness_left']]) }}
                            </p>
                        </section>

                        <section class="bridge-today__block" aria-labelledby="today-level-title">
                            <div class="bridge-today__block-head">
                                <div>
                                    <h3 id="today-level-title" class="bridge-today__subtitle">
                                        {{ __('gamification::filament/pages/today.level.title', ['level' => $level['level']]) }}
                                    </h3>

                                    <p class="bridge-today__hint">
                                        {{ __('gamification::filament/pages/today.level.names.'.min($level['level'], 7)) }}
                                    </p>
                                </div>

                                <span class="bridge-today__figure">
                                    {{ trans_choice('gamification::filament/pages/today.level.points', $level['points'], ['count' => number_format($level['points'])]) }}
                                </span>
                            </div>

                            <div
                                class="bridge-today__bar"
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="{{ $level['percent'] }}"
                                aria-labelledby="today-level-title"
                            >
                                <span class="bridge-today__bar-fill" style="inline-size: {{ $level['percent'] }}%"></span>
                            </div>

                            <p class="bridge-today__hint">
                                {{ $level['to_next'] === null
                                    ? __('gamification::filament/pages/today.level.top')
                                    : trans_choice('gamification::filament/pages/today.level.to-next', $level['to_next'], ['count' => number_format($level['to_next']), 'level' => $level['level'] + 1]) }}
                                @if ($pointsToday !== null)
                                    {{ __('gamification::filament/pages/today.level.today', ['points' => $pointsToday]) }}
                                @endif
                            </p>
                        </section>

                        <section class="bridge-today__block" aria-labelledby="today-entries-title">
                            <h3 id="today-entries-title" class="bridge-today__subtitle">
                                {{ __('gamification::filament/pages/today.entries.title') }}
                            </h3>

                            @if ($entries->isNotEmpty())
                                <ul class="bridge-today__entries">
                                    @foreach ($entries as $entry)
                                        <li class="bridge-today__entry">
                                            <div class="bridge-today__entry-text">
                                                <span>{{ $entry['label'] }}@if ($entry['subject']) · <bdi>{{ $entry['subject'] }}</bdi>@endif</span>
                                                <span class="bridge-today__suggestion-context">{{ $entry['day'] }}@if ($entry['note']) · {{ $entry['note'] }}@endif</span>
                                            </div>

                                            <bdi class="bridge-today__entry-points">{{ $entry['points'] === 0 ? '0' : sprintf('%+d', $entry['points']) }}</bdi>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="bridge-today__empty">{{ __('gamification::filament/pages/today.entries.empty') }}</p>
                            @endif
                        </section>

                        <section class="bridge-today__block" aria-labelledby="today-rules-title">
                            <h3 id="today-rules-title" class="bridge-today__subtitle">
                                {{ __('gamification::filament/pages/today.rules.title') }}
                            </h3>

                            <ul class="bridge-today__entries">
                                @foreach ($rules as $rule)
                                    <li class="bridge-today__entry">
                                        <div class="bridge-today__entry-text">
                                            <span>{{ $rule['label'] }}</span>
                                            <span class="bridge-today__suggestion-context">{{ $rule['help'] }}@if ($rule['daily_cap'] !== null) {{ __('gamification::filament/pages/today.rules.daily-cap', ['count' => $rule['daily_cap']]) }}@endif</span>
                                        </div>

                                        <bdi class="bridge-today__entry-points">{{ sprintf('%+d', $rule['points']) }}</bdi>
                                    </li>
                                @endforeach
                            </ul>

                            <ul class="bridge-today__notes">
                                <li>{{ __('gamification::filament/pages/today.rules.private') }}</li>
                                <li>{{ __('gamification::filament/pages/today.rules.'.$checkedRule) }}</li>
                                <li>{{ __('gamification::filament/pages/today.rules.commitments') }}</li>
                                <li>{{ __('gamification::filament/pages/today.rules.days-off') }}</li>
                                <li>{{ __('gamification::filament/pages/today.rules.kept') }}</li>
                                @if ($waitMinutes !== null)
                                    <li>{{ __('gamification::filament/pages/today.rules.waiting', ['minutes' => $waitMinutes]) }}</li>
                                @endif
                            </ul>
                        </section>
                    </div>
                </details>

                {{-- The one goal shared with the team, as one row; its details one step deeper --}}
                <section class="bridge-today__goal" aria-labelledby="today-goal-title">
                    @if ($goal)
                        <details class="bridge-today__details" wire:key="today-goal" wire:ignore.self>
                            <summary class="bridge-today__summary bridge-today__goal-summary">
                                <span class="bridge-today__goal-text">
                                    <span id="today-goal-title" class="bridge-today__summary-label">
                                        {{ __('gamification::filament/pages/today.goal.title') }}
                                    </span>

                                    <span class="bridge-today__goal-name"><bdi>{{ $goal['title'] }}</bdi> · {{ $goal['metric'] }}</span>
                                </span>

                                <span class="bridge-today__goal-percent">
                                    {{ __('gamification::filament/pages/today.goal.percent', ['percent' => $goal['percent']]) }}
                                </span>

                                <x-filament::icon icon="heroicon-m-chevron-right" class="bridge-today__chevron" />

                                <span class="bridge-today__bar is-thin" aria-hidden="true">
                                    <span class="bridge-today__bar-fill" style="inline-size: {{ $goal['percent'] }}%"></span>
                                    <span class="bridge-today__bar-pace" style="inset-inline-start: {{ $goal['expected_percent'] }}%"></span>
                                </span>
                            </summary>

                            <div class="bridge-today__more">
                                <dl class="bridge-today__facts">
                                    @if ($goal['shows_numbers'])
                                        <div>
                                            <dt>{{ __('gamification::filament/pages/today.goal.so-far') }}</dt>
                                            <dd>{{ __('gamification::filament/pages/today.goal.of', ['value' => $goal['value_label'], 'target' => $goal['target_label']]) }}</dd>
                                        </div>
                                    @endif

                                    @if ($goal['shows_share'])
                                        <div>
                                            <dt>{{ __('gamification::filament/pages/today.goal.my-share') }}</dt>
                                            <dd>
                                                {{ $goal['shows_numbers']
                                                    ? $goal['share_label']
                                                    : __('gamification::filament/pages/today.goal.percent', ['percent' => $goal['share_percent']]) }}
                                            </dd>
                                        </div>
                                    @endif

                                    <div>
                                        <dt>{{ __('gamification::filament/pages/today.goal.pace') }}</dt>
                                        <dd>
                                            {{ match (true) {
                                                $goal['is_reached'] => __('gamification::filament/pages/today.goal.reached'),
                                                $goal['is_behind']  => __('gamification::filament/pages/today.goal.behind', ['percent' => $goal['expected_percent']]),
                                                default             => __('gamification::filament/pages/today.goal.on-pace'),
                                            } }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt>{{ __('gamification::filament/pages/today.goal.ends') }}</dt>
                                        <dd>
                                            {{ trans_choice('gamification::filament/pages/today.goal.days-left', $goal['days_left'], ['count' => $goal['days_left'], 'date' => $goal['ends_on']]) }}
                                        </dd>
                                    </div>
                                </dl>

                                @unless ($goal['shows_share'])
                                    <p class="bridge-today__hint">
                                        {{ __('gamification::filament/pages/today.goal.small-group') }}
                                    </p>
                                @endunless
                            </div>
                        </details>
                    @else
                        <div class="bridge-today__goal-empty">
                            <span id="today-goal-title" class="bridge-today__summary-label">
                                {{ __('gamification::filament/pages/today.goal.title') }}
                            </span>

                            <p class="bridge-today__empty">
                                {{ __('gamification::filament/pages/today.goal.empty') }}
                            </p>
                        </div>
                    @endif
                </section>
            </div>
        </section>
    </div>
</x-filament-panels::page>

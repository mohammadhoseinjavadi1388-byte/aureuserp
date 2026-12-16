<x-dynamic-component
    :component="$getEntryWrapperView()"
    :entry="$entry"
>
    <div class="flex items-start gap-2">
        <x-filament-panels::avatar.user
            size="sm"
            :user="$getRecord()->causer"
            class="cursor-pointer"
        />

        <div class="flex-1 min-w-0 pt-0.5 space-y-1.5">
            <div class="flex items-center gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="text-sm font-semibold text-gray-900 dark:text-gray-100 font-inter cursor-pointer">
                        {{ $getRecord()->causer?->name }}
                    </span>

                    @php
                        $createdAt = $getRecord()->created_at;
                        $shownAt = $createdAt ? \App\Support\JalaliDate::inDisplayTimezone($createdAt) : null;
                    @endphp

                    <time
                        class="text-xs text-gray-500 dark:text-gray-400 font-inter"
                        datetime="{{ $createdAt?->toIso8601String() }}"
                        title="{{ $shownAt ? (\App\Support\JalaliDate::isActive() ? \App\Support\JalaliDate::format($shownAt, 'j F Y H:i') : $shownAt->translatedFormat('M j, Y H:i')) : '' }}"
                    >
                        {{ $createdAt && $createdAt->diffInSeconds(now(), true) < 60
                            ? __('chatter::views/filament/infolists/components/activities/title-text-entry.just-now')
                            : $createdAt?->diffForHumans() }}
                    </time>
                </div>

                <div class="ms-auto shrink-0">
                    <x-filament-actions::group
                        size="md"
                        :tooltip="__('chatter::views/filament/infolists/components/activities/title-text-entry.more-action-tooltip')"
                        dropdown-placement="bottom-end"
                        :actions="[
                            ($this->markAsDoneAction)(['id' => $getRecord()->id]),
                            ($this->editActivity)(['id' => $getRecord()->id]),
                            ($this->cancelActivity)(['id' => $getRecord()->id]),
                        ]"
                        class="text-gray-600 dark:text-gray-300"
                    />
                </div>
            </div>
        </div>
    </div>
</x-dynamic-component>

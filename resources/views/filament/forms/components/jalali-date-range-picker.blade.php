{{--
    The Jalali range calendar of App\Filament\Forms\Components\JalaliDateRangePicker, rendered
    in Persian in place of the package's Gregorian picker. The script behind it is
    resources/js/filament/forms/components/jalali-date-range-picker.js; the look is the
    "Jalali range calendar" section of resources/css/filament/shared/bridge.css.
--}}
@php
    use Filament\Support\View\ComponentAttributeBag;

    $id = $getId();
    $panelId = $id . '-jalali-range-panel';
    $statusId = $id . '-jalali-range-status';
    $statePath = $getStatePath();
    $isDisabled = $isDisabled();
    $calendar = $getJalaliCalendarConfig();
    $accessibilityAttributes = $getAccessibilityAttributes();

    $triggerAttributes = \Filament\Support\prepare_inherited_attributes($getExtraInputAttributeBag())
        ->merge($accessibilityAttributes, escape: false)
        ->merge([
            'aria-controls' => $panelId,
            'aria-expanded' => 'false',
            'aria-haspopup' => 'dialog',
            'autocomplete' => 'off',
            'disabled' => $isDisabled,
            'id' => $id,
            'placeholder' => $getPlaceholder(),
            'readonly' => true,
            'role' => 'combobox',
            'type' => 'text',
            'x-bind:aria-expanded' => 'isOpen.toString()',
            'x-model' => 'displayText',
            'x-on:click' => 'toggle()',
            'x-on:keydown' => 'handleTriggerKeydown($event)',
            'x-ref' => 'trigger',
        ], escape: false);
@endphp

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div hidden data-field-accessibility {{ new ComponentAttributeBag($accessibilityAttributes) }}></div>

    <div
        x-load
        x-load-src="{{ $getJalaliScriptSrc() }}"
        x-data="jalaliDateRangePickerFormComponent({
            calendar: @js($calendar),
            isDisabled: @js($isDisabled),
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
        })"
        x-on:focus-input.stop="$refs.trigger.focus(); open()"
        x-on:keydown.escape="if (isOpen) { $event.preventDefault(); $event.stopPropagation(); cancel() }"
        x-on:click.outside="isOpen && cancel(false)"
        x-on:livewire:navigating.window="close(false)"
        wire:ignore
        wire:key="{{ $id }}.jalali-range.{{ substr(md5(serialize([$calendar, $isDisabled])), 0, 16) }}"
        {{ $attributes->merge($getExtraAttributes(), escape: false)->class(['fi-fo-jalali-date-range-picker']) }}
        {{ $getExtraAlpineAttributeBag() }}
    >
        <div x-ref="anchor">
            <x-filament::input.wrapper
                :disabled="$isDisabled"
                :inline-prefix="$isPrefixInline()"
                :inline-suffix="$isSuffixInline()"
                :prefix="$getPrefixLabel()"
                :prefix-actions="$getPrefixActions()"
                :prefix-icon="$getPrefixIcon()"
                :prefix-icon-color="$getPrefixIconColor()"
                :suffix="$getSuffixLabel()"
                :suffix-actions="$getSuffixActions()"
                :suffix-icon="$getSuffixIcon()"
                :suffix-icon-color="$getSuffixIconColor()"
                :valid="! $errors->has($statePath)"
                :attributes="\Filament\Support\prepare_inherited_attributes($getExtraAttributeBag())"
            >
                <x-filament::input
                    :inline-prefix="$isPrefixInline()"
                    :inline-suffix="$isSuffixInline()"
                    :attributes="$triggerAttributes"
                />
            </x-filament::input.wrapper>
        </div>

        <div
            x-ref="panel"
            id="{{ $panelId }}"
            role="dialog"
            aria-modal="true"
            aria-label="{{ $calendar['labels']['dialog'] }}"
            aria-describedby="{{ $statusId }}"
            x-cloak
            x-show="isOpen"
            x-transition:enter="fi-jalali-range-panel-motion"
            x-transition:enter-start="fi-jalali-range-panel-hidden"
            x-transition:leave="fi-jalali-range-panel-motion"
            x-transition:leave-end="fi-jalali-range-panel-hidden"
            x-on:keydown.tab="trapFocus($event)"
            class="fi-jalali-range-panel"
        >
            <div class="fi-jalali-range-body">
                @if (filled($calendar['ranges']))
                    <div
                        role="group"
                        aria-label="{{ $calendar['labels']['presets'] }}"
                        class="fi-jalali-range-presets"
                    >
                        <template x-for="preset in presets" x-bind:key="preset.label">
                            <button
                                type="button"
                                x-text="preset.label"
                                x-bind:aria-pressed="presetIsActive(preset).toString()"
                                x-bind:class="{ 'fi-active': presetIsActive(preset) }"
                                x-on:click="choosePreset(preset)"
                                class="fi-jalali-range-preset"
                            ></button>
                        </template>
                    </div>
                @endif

                <div class="fi-jalali-range-months">
                    <div aria-live="polite" aria-atomic="true" x-text="announcedMonths" class="sr-only"></div>

                    <template x-for="(month, monthIndex) in visibleMonths" x-bind:key="monthIndex">
                        <div class="fi-jalali-range-month">
                            <div class="fi-jalali-range-month-header">
                                <button
                                    type="button"
                                    x-show="monthIndex === 0"
                                    x-bind:disabled="! canShowPreviousMonth"
                                    x-on:click="showPreviousMonth()"
                                    aria-label="{{ $calendar['labels']['previousMonth'] }}"
                                    class="fi-jalali-range-nav"
                                >
                                    {{ \Filament\Support\generate_icon_html('heroicon-m-chevron-left', attributes: new ComponentAttributeBag(['class' => 'fi-jalali-range-nav-icon'])) }}
                                </button>

                                <span x-show="monthIndex !== 0" aria-hidden="true" class="fi-jalali-range-nav-space"></span>

                                <span x-bind:id="month.titleId" x-text="month.title" class="fi-jalali-range-month-title"></span>

                                <button
                                    type="button"
                                    x-show="monthIndex === visibleMonths.length - 1"
                                    x-bind:disabled="! canShowNextMonth"
                                    x-on:click="showNextMonth()"
                                    aria-label="{{ $calendar['labels']['nextMonth'] }}"
                                    class="fi-jalali-range-nav"
                                >
                                    {{ \Filament\Support\generate_icon_html('heroicon-m-chevron-right', attributes: new ComponentAttributeBag(['class' => 'fi-jalali-range-nav-icon'])) }}
                                </button>

                                <span x-show="monthIndex !== visibleMonths.length - 1" aria-hidden="true" class="fi-jalali-range-nav-space"></span>
                            </div>

                            <div
                                role="grid"
                                x-bind:aria-labelledby="month.titleId"
                                x-on:keydown="handleGridKeydown($event)"
                                x-on:mouseleave="previewDay = null"
                                class="fi-jalali-range-grid"
                            >
                                <div role="row" class="fi-jalali-range-row">
                                    <template x-for="weekday in weekdays" x-bind:key="weekday.index">
                                        <div
                                            role="columnheader"
                                            x-bind:aria-label="weekday.name"
                                            class="fi-jalali-range-weekday"
                                        >
                                            <span aria-hidden="true" x-text="weekday.short"></span>
                                        </div>
                                    </template>
                                </div>

                                <template x-for="(week, weekIndex) in month.weeks" x-bind:key="weekIndex">
                                    <div role="row" class="fi-jalali-range-row">
                                        <template x-for="(cell, cellIndex) in week" x-bind:key="cellIndex">
                                            <div
                                                role="gridcell"
                                                x-bind:data-day="cell ? cell.iso : null"
                                                x-bind:tabindex="cell ? (cell.iso === focusedDay ? 0 : -1) : null"
                                                x-bind:aria-label="cell ? dayLabel(cell.iso) : null"
                                                x-bind:aria-selected="cell ? dayIsSelected(cell.iso).toString() : null"
                                                x-bind:aria-current="cell && cell.iso === @js($calendar['today']) ? 'date' : null"
                                                x-bind:aria-disabled="cell && dayIsDisabled(cell.iso) ? 'true' : null"
                                                x-bind:class="cell ? dayClasses(cell.iso) : { 'fi-empty': true }"
                                                x-on:click="cell && pick(cell.iso)"
                                                x-on:mouseenter="cell && preview(cell.iso)"
                                                x-on:focus="cell && (focusedDay = cell.iso)"
                                                class="fi-jalali-range-day"
                                            >
                                                <span x-text="cell ? cell.day : ''" class="fi-jalali-range-day-mark"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="fi-jalali-range-footer">
                <p id="{{ $statusId }}" role="status" x-text="statusText" class="fi-jalali-range-status"></p>

                <div class="fi-jalali-range-actions">
                    <x-filament::button
                        color="gray"
                        size="sm"
                        x-bind:disabled="! (draftStart || start)"
                        x-on:click="clear()"
                    >
                        {{ $calendar['labels']['clear'] }}
                    </x-filament::button>

                    <x-filament::button
                        color="gray"
                        size="sm"
                        x-on:click="cancel()"
                    >
                        {{ $calendar['labels']['cancel'] }}
                    </x-filament::button>

                    <x-filament::button
                        size="sm"
                        x-bind:disabled="! draftStart"
                        x-on:click="apply()"
                    >
                        {{ $calendar['labels']['apply'] }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    </div>
</x-dynamic-component>

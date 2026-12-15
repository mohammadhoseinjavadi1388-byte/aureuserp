/**
 * Jalali (Solar Hijri) range calendar for the date range field of the dashboards and the
 * reports (App\Filament\Forms\Components\JalaliDateRangePicker). In Persian it takes the
 * place of the Gregorian calendar of malzariey/filament-daterangepicker-filter.
 *
 * Only the screen is Jalali. The field state is written exactly as the package writes it:
 * two Gregorian dates in the field's display format joined by its separator
 * (`21/03/2026 - 20/03/2027`), so every page and widget reads it unchanged.
 *
 * Inside, a day is a Gregorian `YYYY-MM-DD` string. Such strings sort as dates, so ranges are
 * compared as text, and they are turned into Jalali days with the arithmetic of
 * App\Support\JalaliDate (../utilities/jalali-calendar.js), so a date reads the same here as
 * in a table or in the helper text under the field. Nothing reads the browser's time zone:
 * "today" comes from the server.
 *
 * The pop-up is a modal dialog: focus moves into it when it opens, Tab stays inside it, and
 * Escape or a click outside cancels it and returns focus to the field. The calendar grid
 * follows the WAI-ARIA date picker pattern (arrow keys by day and week, Home and End to the
 * ends of the week, Page Up and Page Down by month, with Shift by year).
 *
 * Built by `npm run build:jalali-range-picker` into public/js/filament/forms/components.
 */

import dayjs from 'dayjs/esm'
import customParseFormat from 'dayjs/esm/plugin/customParseFormat'
import {
    autoUpdate,
    computePosition,
    flip,
    offset,
    shift,
    size,
} from '@floating-ui/dom'
import {
    observeFieldAccessibility,
    setFieldAccessibilityAttributes,
} from '../../../../../vendor/filament/forms/resources/js/utilities/field-accessibility.js'
import {
    daysInJalaliMonth,
    toGregorian,
    toJalali,
} from '../utilities/jalali-calendar.js'

dayjs.extend(customParseFormat)

const ISO_FORMAT = 'YYYY-MM-DD'

/**
 * Two months side by side need about 32rem of calendar; below this width one month is shown.
 */
const TWO_MONTHS_QUERY = '(min-width: 48rem)'

const pad = (number, length = 2) => String(number).padStart(length, '0')

const isoFromParts = (year, month, day) =>
    `${pad(year, 4)}-${pad(month)}-${pad(day)}`

const partsFromIso = (iso) => iso.split('-').map(Number)

const isoFromJalali = (jalaliYear, jalaliMonth, jalaliDay) =>
    isoFromParts(...toGregorian(jalaliYear, jalaliMonth, jalaliDay))

const jalaliFromIso = (iso) => toJalali(...partsFromIso(iso))

/**
 * Calendar arithmetic on UTC midnights, so a daylight saving change never moves a day.
 */
const utcDate = (iso) => {
    const [year, month, day] = partsFromIso(iso)

    return new Date(Date.UTC(year, month - 1, day))
}

const addDays = (iso, days) => {
    const date = utcDate(iso)

    date.setUTCDate(date.getUTCDate() + days)

    return isoFromParts(
        date.getUTCFullYear(),
        date.getUTCMonth() + 1,
        date.getUTCDate(),
    )
}

/**
 * @returns {number} 0 for Sunday to 6 for Saturday, as Day.js `day()` and PHP `w`
 */
const weekdayOf = (iso) => utcDate(iso).getUTCDay()

/**
 * A Jalali month as one number (year × 12 + month − 1), so months can be added and compared.
 */
const monthIndexOf = (iso) => {
    const [jalaliYear, jalaliMonth] = jalaliFromIso(iso)

    return jalaliYear * 12 + jalaliMonth - 1
}

const monthOfIndex = (index) => [Math.floor(index / 12), (index % 12) + 1]

/**
 * The same day some Jalali months later; a day past the end of a month becomes its last day.
 */
const addJalaliMonths = (iso, months) => {
    const [jalaliYear, jalaliMonth, jalaliDay] = jalaliFromIso(iso)
    const [year, month] = monthOfIndex(jalaliYear * 12 + jalaliMonth - 1 + months)

    return isoFromJalali(
        year,
        month,
        Math.min(jalaliDay, daysInJalaliMonth(year, month)),
    )
}

export default function jalaliDateRangePickerFormComponent({
    calendar,
    isDisabled,
    state,
}) {
    const weekStart = calendar.firstDayOfWeek % 7

    const firstDay = isoFromJalali(calendar.firstYear, 1, 1)

    const lastDay = isoFromJalali(
        calendar.lastYear,
        12,
        daysInJalaliMonth(calendar.lastYear, 12),
    )

    const toIso = (value) => {
        const date = dayjs(value)

        return date.isValid() ? date.format(ISO_FORMAT) : null
    }

    const monthName = (jalaliMonth) => calendar.months[jalaliMonth - 1]

    /**
     * «1 آذر 1405»: digits stay Latin, the Persian font draws them.
     */
    const longDate = (iso) => {
        const [jalaliYear, jalaliMonth, jalaliDay] = jalaliFromIso(iso)

        return `${jalaliDay} ${monthName(jalaliMonth)} ${jalaliYear}`
    }

    const shortDate = (iso) => {
        const [jalaliYear, jalaliMonth, jalaliDay] = jalaliFromIso(iso)

        return `${pad(jalaliYear, 4)}/${pad(jalaliMonth)}/${pad(jalaliDay)}`
    }

    const fill = (template, replacements) =>
        Object.entries(replacements).reduce(
            (text, [key, value]) => text.replaceAll(`:${key}`, value),
            template,
        )

    return {
        state,

        isOpen: false,

        isRtl: false,

        start: null,

        end: null,

        draftStart: null,

        draftEnd: null,

        previewDay: null,

        focusedDay: null,

        viewMonth: monthIndexOf(calendar.today),

        calendarCount: 1,

        displayText: '',

        announcedMonths: '',

        panelGeneration: 0,

        positioningCleanup: null,

        accessibilityObserver: null,

        twoMonthsQuery: null,

        twoMonthsListener: null,

        labels: calendar.labels,

        presets: Object.entries(calendar.ranges ?? {})
            .map(([label, range]) => ({
                label,
                start: toIso(range?.[0]),
                end: toIso(range?.[1]),
            }))
            .filter((preset) => preset.start && preset.end),

        weekdays: Array.from({ length: 7 }, (_, offset) => {
            const index = (weekStart + offset) % 7
            const name = calendar.weekdays[index]

            return { index, name, short: name.charAt(0) }
        }),

        init() {
            this.readState()

            this.$watch('state', () => {
                this.readState()

                if (!this.isOpen) {
                    this.resetDraft()
                }
            })

            this.twoMonthsQuery = window.matchMedia(TWO_MONTHS_QUERY)
            this.calendarCount = this.twoMonthsQuery.matches ? 2 : 1
            this.twoMonthsListener = (event) => {
                this.calendarCount = event.matches ? 2 : 1

                if (this.focusedDay) {
                    this.showMonthOf(this.focusedDay)
                }
            }
            this.twoMonthsQuery.addEventListener(
                'change',
                this.twoMonthsListener,
            )

            this.accessibilityObserver = observeFieldAccessibility(
                this.$el,
                (attributes) =>
                    setFieldAccessibilityAttributes(
                        this.$refs.trigger,
                        attributes,
                    ),
            )
        },

        destroy() {
            this.stopPositioning()
            this.accessibilityObserver?.disconnect()
            this.twoMonthsQuery?.removeEventListener(
                'change',
                this.twoMonthsListener,
            )
        },

        /**
         * The months on screen: one on a narrow screen, two from 48rem. Each week is seven
         * cells from Saturday to Friday; a cell outside the month is null.
         */
        get visibleMonths() {
            return Array.from({ length: this.calendarCount }, (_, offset) => {
                const index = this.viewMonth + offset
                const [jalaliYear, jalaliMonth] = monthOfIndex(index)
                const first = isoFromJalali(jalaliYear, jalaliMonth, 1)
                const leading = (weekdayOf(first) - weekStart + 7) % 7
                const length = daysInJalaliMonth(jalaliYear, jalaliMonth)

                const cells = [
                    ...Array(leading).fill(null),
                    ...Array.from({ length }, (_, day) => ({
                        iso: addDays(first, day),
                        day: day + 1,
                    })),
                ]

                while (cells.length % 7) {
                    cells.push(null)
                }

                const weeks = []

                for (let week = 0; week < cells.length; week += 7) {
                    weeks.push(cells.slice(week, week + 7))
                }

                return {
                    key: index,
                    titleId: `${calendar.id}-jalali-month-${offset}`,
                    title: `${monthName(jalaliMonth)} ${jalaliYear}`,
                    weeks,
                }
            })
        },

        get canShowPreviousMonth() {
            return this.viewMonth > calendar.firstYear * 12
        },

        get canShowNextMonth() {
            return (
                this.viewMonth + this.calendarCount - 1 <
                calendar.lastYear * 12 + 11
            )
        },

        /**
         * What the line at the foot of the pop-up says, and what a screen reader hears after
         * each pick: what to do next, or the range that Apply will set.
         */
        get statusText() {
            if (this.draftStart && this.draftEnd) {
                return fill(this.labels.range, {
                    start: longDate(this.draftStart),
                    end: longDate(this.draftEnd),
                })
            }

            if (this.draftStart) {
                return fill(this.labels.pickEnd, {
                    start: longDate(this.draftStart),
                })
            }

            return this.labels.pickStart
        },

        /**
         * The two ends of the range drawn on the calendar: the picked one, or while the last
         * day is still being chosen, the first day and the day under the pointer or focus.
         */
        get drawnRange() {
            if (!this.draftStart) {
                return null
            }

            const end = this.draftEnd ?? this.previewDay ?? this.draftStart

            return end < this.draftStart
                ? [end, this.draftStart]
                : [this.draftStart, end]
        },

        readState() {
            const [start, end] = this.parseState(this.state)

            this.start = start
            this.end = end
            this.displayText = this.getDisplayText()
        },

        /**
         * @returns {[?string, ?string]} the state's two days as `YYYY-MM-DD`
         */
        parseState(value) {
            if (typeof value !== 'string' || !value.trim()) {
                return [null, null]
            }

            const parts = value.split(calendar.separator)

            if (parts.length !== 2) {
                return [null, null]
            }

            const [start, end] = parts.map((part) =>
                dayjs(part.trim(), calendar.displayFormat, true),
            )

            if (!start.isValid() || !end.isValid()) {
                return [null, null]
            }

            const days = [start.format(ISO_FORMAT), end.format(ISO_FORMAT)]

            return days[1] < days[0] ? [days[1], days[0]] : days
        },

        formatState(startDay, endDay) {
            return [startDay, endDay]
                .map((day) =>
                    dayjs(day, ISO_FORMAT, true).format(calendar.displayFormat),
                )
                .join(calendar.separator)
        },

        /**
         * A preset's name when the range is a preset and the field asks for it, otherwise the
         * two Jalali dates.
         */
        getDisplayText() {
            if (!this.start || !this.end) {
                return ''
            }

            if (calendar.useRangeLabels) {
                const preset = this.presets.find(
                    (preset) =>
                        preset.start === this.start && preset.end === this.end,
                )

                if (preset) {
                    return preset.label
                }
            }

            return `${shortDate(this.start)} – ${shortDate(this.end)}`
        },

        resetDraft() {
            this.draftStart = this.start
            this.draftEnd = this.end
            this.previewDay = null
        },

        toggle() {
            this.isOpen ? this.cancel() : this.open()
        },

        open() {
            if (this.isOpen || isDisabled) {
                return
            }

            this.resetDraft()
            this.isRtl = getComputedStyle(this.$el).direction === 'rtl'
            this.focusedDay = this.clampDay(this.start ?? calendar.today)
            this.viewMonth = monthIndexOf(this.focusedDay)
            this.announceMonths()
            this.isOpen = true

            const generation = ++this.panelGeneration

            this.$nextTick(() =>
                requestAnimationFrame(() => {
                    if (!this.isOpen || generation !== this.panelGeneration) {
                        return
                    }

                    this.startPositioning(generation)
                    this.focusDayCell()
                }),
            )
        },

        close(shouldRestoreFocus = true) {
            if (!this.isOpen) {
                return
            }

            this.isOpen = false
            this.panelGeneration++
            this.previewDay = null
            this.stopPositioning()

            if (shouldRestoreFocus) {
                this.$refs.trigger?.focus({ preventScroll: true })
            }
        },

        cancel(shouldRestoreFocus = true) {
            this.resetDraft()
            this.close(shouldRestoreFocus)
        },

        /**
         * A first day alone is taken as a one-day range.
         */
        apply() {
            if (!this.draftStart) {
                this.cancel()

                return
            }

            this.start = this.draftStart
            this.end = this.draftEnd ?? this.draftStart
            this.displayText = this.getDisplayText()
            this.state = this.formatState(this.start, this.end)
            this.close()
        },

        clear() {
            this.start = null
            this.end = null
            this.resetDraft()
            this.displayText = ''
            this.state = null
            this.close()
        },

        pick(day) {
            if (this.dayIsDisabled(day)) {
                return
            }

            this.focusedDay = day

            if (!this.draftStart || this.draftEnd) {
                this.draftStart = day
                this.draftEnd = null
                this.previewDay = null

                return
            }

            if (day < this.draftStart) {
                this.draftEnd = this.draftStart
                this.draftStart = day
            } else {
                this.draftEnd = day
            }

            this.previewDay = null

            if (calendar.autoApply) {
                this.apply()
            }
        },

        preview(day) {
            if (this.draftStart && !this.draftEnd && !this.dayIsDisabled(day)) {
                this.previewDay = day
            }
        },

        choosePreset(preset) {
            this.draftStart = preset.start
            this.draftEnd = preset.end
            this.previewDay = null
            this.focusedDay = this.clampDay(preset.start)
            this.viewMonth = monthIndexOf(this.focusedDay)
            this.announceMonths()

            if (calendar.autoApply) {
                this.apply()
            }
        },

        presetIsActive(preset) {
            return (
                this.draftStart === preset.start && this.draftEnd === preset.end
            )
        },

        showPreviousMonth() {
            if (!this.canShowPreviousMonth) {
                return
            }

            this.viewMonth--
            this.focusedDay = this.clampDay(addJalaliMonths(this.focusedDay, -1))
            this.showMonthOf(this.focusedDay)
            this.announceMonths()
        },

        showNextMonth() {
            if (!this.canShowNextMonth) {
                return
            }

            this.viewMonth++
            this.focusedDay = this.clampDay(addJalaliMonths(this.focusedDay, 1))
            this.showMonthOf(this.focusedDay)
            this.announceMonths()
        },

        /**
         * Moves the view only as far as needed to bring the day's month on screen.
         */
        showMonthOf(day) {
            const index = monthIndexOf(day)

            if (index < this.viewMonth) {
                this.viewMonth = index
            } else if (index > this.viewMonth + this.calendarCount - 1) {
                this.viewMonth = index - this.calendarCount + 1
            }
        },

        announceMonths() {
            this.$nextTick(() => {
                this.announcedMonths = this.visibleMonths
                    .map((month) => month.title)
                    .join('، ')
            })
        },

        clampDay(day) {
            if (day < firstDay) {
                return firstDay
            }

            return day > lastDay ? lastDay : day
        },

        handleTriggerKeydown(event) {
            if (
                ['Enter', ' ', 'ArrowDown'].includes(event.key) &&
                !event.ctrlKey &&
                !event.metaKey
            ) {
                event.preventDefault()
                this.open()
            }
        },

        handleGridKeydown(event) {
            const day = this.focusedDay

            if (!day) {
                return
            }

            const step = this.isRtl ? -1 : 1
            const fromWeekStart = (weekdayOf(day) - weekStart + 7) % 7
            let target = null

            switch (event.key) {
                case 'ArrowRight':
                    target = addDays(day, step)
                    break
                case 'ArrowLeft':
                    target = addDays(day, -step)
                    break
                case 'ArrowUp':
                    target = addDays(day, -7)
                    break
                case 'ArrowDown':
                    target = addDays(day, 7)
                    break
                case 'Home':
                    target = addDays(day, -fromWeekStart)
                    break
                case 'End':
                    target = addDays(day, 6 - fromWeekStart)
                    break
                case 'PageUp':
                    target = addJalaliMonths(day, event.shiftKey ? -12 : -1)
                    break
                case 'PageDown':
                    target = addJalaliMonths(day, event.shiftKey ? 12 : 1)
                    break
                case 'Enter':
                case ' ':
                    event.preventDefault()
                    this.pick(day)

                    return
                default:
                    return
            }

            event.preventDefault()

            const previousMonth = this.viewMonth

            this.focusedDay = this.clampDay(target)
            this.preview(this.focusedDay)
            this.showMonthOf(this.focusedDay)

            if (this.viewMonth !== previousMonth) {
                this.announceMonths()
            }

            this.focusDayCell()
        },

        /**
         * Moves focus to the focused day once Alpine has drawn it. The months are keyed by
         * position, so their cells are reused when the view changes; a second try on the
         * next frame covers a month that is drawn for the first time.
         */
        focusDayCell() {
            const focus = () => {
                if (!this.isOpen) {
                    return true
                }

                const cell = this.$refs.panel?.querySelector(
                    `[data-day="${this.focusedDay}"]`,
                )

                cell?.focus({ preventScroll: true })

                return Boolean(cell) && document.activeElement === cell
            }

            this.$nextTick(() => {
                if (!focus()) {
                    requestAnimationFrame(focus)
                }
            })
        },

        /**
         * Tab and Shift+Tab go round the controls of the pop-up and never leave it.
         */
        trapFocus(event) {
            const controls = [
                ...this.$refs.panel.querySelectorAll(
                    'button:not([disabled]), [tabindex="0"]',
                ),
            ].filter((control) => control.getClientRects().length > 0)

            if (!controls.length) {
                return
            }

            const first = controls[0]
            const last = controls[controls.length - 1]
            const current = controls.indexOf(document.activeElement)

            if (event.shiftKey && current <= 0) {
                event.preventDefault()
                last.focus()
            } else if (!event.shiftKey && current === controls.length - 1) {
                event.preventDefault()
                first.focus()
            } else if (current === -1) {
                event.preventDefault()
                first.focus()
            }
        },

        dayIsDisabled(day) {
            return (
                day < firstDay ||
                day > lastDay ||
                (calendar.minDate !== null && day < calendar.minDate) ||
                (calendar.maxDate !== null && day > calendar.maxDate)
            )
        },

        dayIsSelected(day) {
            const range = this.drawnRange

            return range !== null && day >= range[0] && day <= range[1]
        },

        dayClasses(day) {
            const range = this.drawnRange
            const isStart = range !== null && day === range[0]
            const isEnd = range !== null && day === range[1]

            return {
                'fi-range-edge': isStart || isEnd,
                'fi-range-start': isStart && range[0] !== range[1],
                'fi-range-end': isEnd && range[0] !== range[1],
                'fi-in-range':
                    range !== null && day > range[0] && day < range[1],
                'fi-tentative':
                    this.draftEnd === null &&
                    day === this.previewDay &&
                    day !== this.draftStart,
                'fi-today': day === calendar.today,
                'fi-disabled': this.dayIsDisabled(day),
            }
        },

        dayLabel(day) {
            return `${calendar.weekdays[weekdayOf(day)]} ${longDate(day)}`
        },

        startPositioning(generation) {
            const anchor = this.$refs.anchor
            const panel = this.$refs.panel

            if (!anchor || !panel) {
                return
            }

            this.stopPositioning()

            this.positioningCleanup = autoUpdate(anchor, panel, () =>
                computePosition(anchor, panel, {
                    placement: 'bottom-start',
                    strategy: 'absolute',
                    middleware: [
                        offset(8),
                        flip({ padding: 8 }),
                        shift({ padding: 8 }),
                        size({
                            padding: 8,
                            apply: ({ availableHeight }) => {
                                panel.style.maxBlockSize = `${Math.max(availableHeight, 240)}px`
                            },
                        }),
                    ],
                }).then(({ x, y, placement }) => {
                    if (!this.isOpen || generation !== this.panelGeneration) {
                        return
                    }

                    Object.assign(panel.style, {
                        left: `${x}px`,
                        top: `${y}px`,
                        transformOrigin: this.transformOriginFor(placement),
                    })
                }),
            )
        },

        stopPositioning() {
            this.positioningCleanup?.()
            this.positioningCleanup = null
        },

        /**
         * The pop-up grows from the corner of the field it is attached to.
         */
        transformOriginFor(placement) {
            const [side, alignment] = placement.split('-')
            const vertical = side === 'top' ? 'bottom' : 'top'

            if (!alignment) {
                return `center ${vertical}`
            }

            const isAtLeft = (alignment === 'start') !== this.isRtl

            return `${isAtLeft ? 'left' : 'right'} ${vertical}`
        },
    }
}

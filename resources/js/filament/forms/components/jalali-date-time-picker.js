/**
 * Jalali (Solar Hijri) fork of Filament's date-time picker
 * (vendor/filament/forms/resources/js/components/date-time-picker.js, Filament 5.10).
 *
 * It drives the markup Filament's DateTimePicker renders, unchanged, so the method and
 * property names below are the ones that markup calls. What differs from the original:
 *
 * - `focusedDate` and every date the calendar shows are JalaliDateTime values: the month
 *   grid, the month and year controls, the labels and the text in the field are Jalali.
 * - The form state is still written as a Gregorian `YYYY-MM-DD HH:mm:ss` string, and the
 *   minimum, maximum and disabled dates are still compared in Gregorian.
 * - Month and weekday names arrive from PHP (App\Support\JalaliDate), not from Day.js locales.
 * - Digits typed from a Persian or Arabic keyboard into the year and time boxes are taken
 *   as Latin digits (see handleNumberBeforeInput).
 * - Only the Jalali years PHP names (`calendar.firstYear` to `calendar.lastYear`) can be typed
 *   or picked. A year outside them is refused with a message; it is never clamped.
 * - Fields without a date (time only) are not handled here; they keep Filament's own picker.
 *
 * Built by `npm run build:jalali-picker` into public/js/filament/forms/components.
 */

import dayjs from 'dayjs/esm'
import advancedFormat from 'dayjs/esm/plugin/advancedFormat'
import utc from 'dayjs/esm/plugin/utc'
import {
    autoUpdate,
    computePosition,
    flip,
    offset,
    shift,
} from '@floating-ui/dom'
import {
    observeFieldAccessibility,
    setFieldAccessibilityAttributes,
} from '../../../../../vendor/filament/forms/resources/js/utilities/field-accessibility.js'
import { JalaliDateTime } from '../utilities/jalali-calendar.js'
import { hasLocalDigits, toLatinDigits } from '../utilities/latin-digits.js'

dayjs.extend(advancedFormat)
dayjs.extend(utc)

export default function jalaliDateTimePickerFormComponent({
    calendar,
    defaultFocusedDate,
    displayFormat,
    firstDayOfWeek,
    isAutofocused,
    shouldCloseOnDateSelection,
    state,
}) {
    const weekStart = firstDayOfWeek % 7

    const toJalali = (gregorian) => new JalaliDateTime(gregorian, calendar)

    const fromWeekStart = (labels) => [
        ...labels.slice(weekStart),
        ...labels.slice(0, weekStart),
    ]

    return {
        weeksInFocusedMonth: [],

        displayText: '',

        renderedMonth: null,

        isPanelOpen: false,

        isPanelReady: false,

        isDestroyed: false,

        panelGeneration: 0,

        focusGeneration: 0,

        positionGeneration: 0,

        positioningCleanup: null,

        accessibilityObserver: null,

        inputListenersCleanup: null,

        focusedDate: null,

        focusedMonth: null,

        focusedYear: null,

        hasValidationMessage: false,

        hour: null,

        isClearingState: false,

        minute: null,

        second: null,

        state,

        defaultFocusedDate,

        dayLabels: [],

        fullDayLabels: [],

        months: [],

        init() {
            this.$nextTick(() => {
                if (this.isDestroyed) {
                    return
                }

                this.focusedDate ??=
                    this.getDefaultFocusedDate() ?? this.getToday()
                this.focusedMonth ??= this.focusedDate.month()
                this.focusedYear ??= this.focusedDate.year()
            })

            let date =
                this.getSelectedDate() ??
                this.getDefaultFocusedDate() ??
                this.getToday()

            if (this.dateIsOutsideLimits(date)) {
                date = null
            }

            this.hour = date?.hour() ?? 0
            this.minute = date?.minute() ?? 0
            this.second = date?.second() ?? 0

            this.setDisplayText()
            this.setMonths()
            this.setDayLabels()

            this.accessibilityObserver = observeFieldAccessibility(
                this.$el,
                (attributes) =>
                    setFieldAccessibilityAttributes(
                        this.$refs.button,
                        attributes,
                    ),
            )

            this.inputListenersCleanup = this.listenToPanelInputs(this.$el)

            if (isAutofocused) {
                this.$nextTick(() => {
                    if (!this.isDestroyed) {
                        this.togglePanelVisibility()
                    }
                })
            }

            this.$watch('focusedMonth', () => {
                this.focusedMonth = +this.focusedMonth

                if (this.focusedDate.month() === this.focusedMonth) {
                    return
                }

                this.focusedDate = this.focusedDate.month(this.focusedMonth)
            })

            this.$watch('focusedYear', () => {
                this.getYearInput()?.setCustomValidity('')

                if (this.focusedYear?.length > 4) {
                    this.focusedYear = this.focusedYear.substring(0, 4)
                }

                if (!this.focusedYear || this.focusedYear?.length !== 4) {
                    if (!this.yearInputHasFocus()) {
                        this.restoreFocusedYear()
                    }

                    return
                }

                let year = +this.focusedYear

                if (!Number.isInteger(year)) {
                    year = this.getToday().year()

                    this.focusedYear = year
                }

                if (this.focusedDate.year() === year) {
                    return
                }

                if (!this.yearIsSupported(year)) {
                    this.refuseFocusedYear()

                    return
                }

                this.focusedDate = this.focusedDate.year(year)
            })

            this.$watch('focusedDate', () => {
                const shouldFocusCalendar = this.$refs.calendar?.contains(
                    document.activeElement,
                )
                let month = this.focusedDate.month()
                let year = this.focusedDate.year()

                if (this.focusedMonth !== month) {
                    this.focusedMonth = month
                }

                if (this.focusedYear !== year) {
                    this.focusedYear = year
                }

                this.setupDaysGrid()

                if (shouldFocusCalendar) {
                    this.focusCalendarDate()
                }
            })

            this.$watch('hour', () => {
                let hour = +this.hour

                if (!Number.isInteger(hour)) {
                    this.hour = 0
                } else if (hour > 23) {
                    this.hour = 0
                } else if (hour < 0) {
                    this.hour = 23
                } else {
                    this.hour = hour
                }

                if (this.isClearingState) {
                    return
                }

                let date = this.getSelectedDate() ?? this.focusedDate

                this.setState(date.hour(this.hour ?? 0))
            })

            this.$watch('minute', () => {
                let minute = +this.minute

                if (!Number.isInteger(minute)) {
                    this.minute = 0
                } else if (minute > 59) {
                    this.minute = 0
                } else if (minute < 0) {
                    this.minute = 59
                } else {
                    this.minute = minute
                }

                if (this.isClearingState) {
                    return
                }

                let date = this.getSelectedDate() ?? this.focusedDate

                this.setState(date.minute(this.minute ?? 0))
            })

            this.$watch('second', () => {
                let second = +this.second

                if (!Number.isInteger(second)) {
                    this.second = 0
                } else if (second > 59) {
                    this.second = 0
                } else if (second < 0) {
                    this.second = 59
                } else {
                    this.second = second
                }

                if (this.isClearingState) {
                    return
                }

                let date = this.getSelectedDate() ?? this.focusedDate

                this.setState(date.second(this.second ?? 0))
            })

            this.$watch('state', () => {
                if (this.state === undefined) {
                    return
                }

                let date = this.getSelectedDate()

                if (date === null) {
                    this.clearState()

                    return
                }

                if (this.dateIsOutsideLimits(date)) {
                    date = null
                }

                const newHour = date?.hour() ?? 0
                if (this.hour !== newHour) {
                    this.hour = newHour
                }

                const newMinute = date?.minute() ?? 0
                if (this.minute !== newMinute) {
                    this.minute = newMinute
                }

                const newSecond = date?.second() ?? 0
                if (this.second !== newSecond) {
                    this.second = newSecond
                }

                this.setDisplayText()
            })
        },

        checkTimeInputValidity(event) {
            const el = event.target
            if (this.isOpen() && !el.validity.valid) {
                el.reportValidity()
            }
        },

        clearState() {
            this.isClearingState = true

            this.setState(null)

            this.hour = 0
            this.minute = 0
            this.second = 0

            this.$nextTick(() => (this.isClearingState = false))
        },

        dateIsDisabled(date) {
            if (!this.yearIsSupported(date.year())) {
                return true
            }

            if (
                JSON.parse(this.$refs?.disabledDates?.value || '[]').some(
                    (disabledDate) => {
                        // Preserve browser-calendar projection for explicitly zoned and other non-canonical values.
                        disabledDate =
                            typeof disabledDate === 'string' &&
                            /^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?)?$/.test(
                                disabledDate,
                            )
                                ? dayjs.utc(disabledDate)
                                : dayjs.utc(
                                      dayjs(disabledDate).format('YYYY-MM-DD'),
                                  )

                        if (!disabledDate.isValid()) {
                            return false
                        }

                        return disabledDate.isSame(date.gregorian, 'day')
                    },
                )
            ) {
                return true
            }

            if (
                this.getMaxDate() &&
                date.gregorian.isAfter(this.getMaxDate(), 'day')
            ) {
                return true
            }

            if (
                this.getMinDate() &&
                date.gregorian.isBefore(this.getMinDate(), 'day')
            ) {
                return true
            }

            return false
        },

        dayIsDisabled(day) {
            this.focusedDate ??= this.getToday()

            return this.dateIsDisabled(this.focusedDate.date(day))
        },

        dayIsSelected(day) {
            let selectedDate = this.getSelectedDate()

            if (selectedDate === null) {
                return false
            }

            this.focusedDate ??= this.getToday()

            return (
                selectedDate.date() === day &&
                selectedDate.month() === this.focusedDate.month() &&
                selectedDate.year() === this.focusedDate.year()
            )
        },

        dayIsToday(day) {
            let date = this.getToday()
            this.focusedDate ??= date

            return (
                date.date() === day &&
                date.month() === this.focusedDate.month() &&
                date.year() === this.focusedDate.year()
            )
        },

        handleTriggerKeydown(event) {
            if (
                event.altKey ||
                event.ctrlKey ||
                event.metaKey ||
                ![
                    'Enter',
                    ' ',
                    'ArrowLeft',
                    'ArrowRight',
                    'ArrowUp',
                    'ArrowDown',
                ].includes(event.key)
            ) {
                return
            }

            event.preventDefault()
            event.stopPropagation()

            if (this.isOpen()) {
                this.focusCalendarDate()
            } else {
                this.togglePanelVisibility()
            }
        },

        handleFocusOut(event) {
            if (event.target === this.getYearInput()) {
                this.settleYearInput()
            }

            const generation = this.panelGeneration

            if (
                event.relatedTarget &&
                !this.$refs.calendar?.contains(event.relatedTarget)
            ) {
                this.focusGeneration++
            }

            const focusGeneration = this.focusGeneration

            this.$nextTick(() =>
                requestAnimationFrame(() => {
                    if (
                        !this.isDestroyed &&
                        generation === this.panelGeneration &&
                        focusGeneration === this.focusGeneration &&
                        this.isOpen() &&
                        !this.$el.contains(document.activeElement)
                    ) {
                        this.closePanel()
                    }
                }),
            )
        },

        handleCalendarKeydown(event) {
            if (event.altKey || event.ctrlKey || event.metaKey) {
                return
            }

            const isRtl =
                getComputedStyle(this.$refs.calendar).direction === 'rtl'
            const weekDay = (this.focusedDate.day() - weekStart + 7) % 7
            let focusedDate = this.focusedDate

            switch (event.key) {
                case 'ArrowLeft':
                    focusedDate = focusedDate.add(isRtl ? 1 : -1, 'day')
                    break
                case 'ArrowRight':
                    focusedDate = focusedDate.add(isRtl ? -1 : 1, 'day')
                    break
                case 'ArrowUp':
                    focusedDate = focusedDate.subtract(7, 'day')
                    break
                case 'ArrowDown':
                    focusedDate = focusedDate.add(7, 'day')
                    break
                case 'Home':
                    focusedDate = focusedDate.subtract(weekDay, 'day')
                    break
                case 'End':
                    focusedDate = focusedDate.add(6 - weekDay, 'day')
                    break
                case 'PageUp':
                case 'PageDown':
                    focusedDate = focusedDate.add(
                        event.key === 'PageUp' ? -1 : 1,
                        event.shiftKey ? 'year' : 'month',
                    )
                    break
                case 'Enter':
                case ' ':
                    this.selectDate()
                    event.preventDefault()
                    event.stopPropagation()

                    return
                case 'Tab':
                    this.$refs.calendar
                        .querySelector(
                            `[data-date="${this.focusedDate.format('YYYY-MM-DD')}"]`,
                        )
                        ?.focus({ preventScroll: true })

                    return
                default:
                    return
            }

            event.preventDefault()
            event.stopPropagation()

            if (
                !this.yearIsSupported(focusedDate.year()) &&
                this.yearIsSupported(this.focusedDate.year())
            ) {
                return
            }

            if (this.renderedMonth !== focusedDate.format('YYYY-MM')) {
                // Keep keyboard events in the grid while Alpine replaces the focused row.
                this.$refs.calendar.focus({ preventScroll: true })
            }

            this.focusedDate = focusedDate
            this.focusCalendarDate()
        },

        focusCalendarDate(generation = ++this.focusGeneration) {
            const focusDate = () => {
                if (
                    this.isDestroyed ||
                    !this.$el.isConnected ||
                    !this.isOpen() ||
                    generation !== this.focusGeneration
                ) {
                    return
                }

                this.$refs.calendar
                    ?.querySelector(
                        `[data-date="${this.focusedDate.format('YYYY-MM-DD')}"]`,
                    )
                    ?.focus({ preventScroll: true })
            }

            this.$nextTick(() =>
                this.isPanelReady
                    ? focusDate()
                    : requestAnimationFrame(focusDate),
            )
        },

        getCalendarLabel() {
            return this.focusedDate?.format('MMMM YYYY') ?? ''
        },

        getDayLabel(day) {
            return this.focusedDate.date(day).format('dddd D MMMM YYYY')
        },

        getMaxDate() {
            return this.getDateLimit(this.$refs.maxDate?.value)
        },

        getMinDate() {
            return this.getDateLimit(this.$refs.minDate?.value)
        },

        getDateLimit(value) {
            const date = dayjs.utc(value)

            return date.isValid() ? date : null
        },

        dateIsOutsideLimits(date) {
            const minimum = this.getMinDate()
            const maximum = this.getMaxDate()

            return (
                (minimum !== null && date.gregorian.isBefore(minimum)) ||
                (maximum !== null && date.gregorian.isAfter(maximum))
            )
        },

        getSelectedDate() {
            if (this.state === undefined) {
                return null
            }

            if (this.state === null) {
                return null
            }

            const date = dayjs.utc(this.state)

            if (!date.isValid()) {
                return null
            }

            return toJalali(date)
        },

        getDefaultFocusedDate() {
            if (this.defaultFocusedDate === null) {
                return null
            }

            const defaultFocusedDate = dayjs.utc(this.defaultFocusedDate)

            if (!defaultFocusedDate.isValid()) {
                return null
            }

            return toJalali(defaultFocusedDate)
        },

        getToday() {
            // Use UTC only as a neutral calendar, preserving the browser's local date.
            return toJalali(dayjs.utc(dayjs().format('YYYY-MM-DD')))
        },

        togglePanelVisibility(shouldFocusCalendar = true) {
            if (this.isDestroyed) {
                return
            }

            if (this.isOpen()) {
                this.closePanel(true)

                return
            }

            const minimum = this.getMinDate()

            this.focusedDate =
                this.getSelectedDate() ??
                this.focusedDate ??
                (minimum ? toJalali(minimum) : this.getToday())

            this.setupDaysGrid()

            this.isPanelOpen = true
            const generation = ++this.panelGeneration
            const focusGeneration = ++this.focusGeneration

            this.$nextTick(() =>
                requestAnimationFrame(() => {
                    if (
                        this.isDestroyed ||
                        !this.$el.isConnected ||
                        !this.isOpen() ||
                        generation !== this.panelGeneration
                    ) {
                        return
                    }

                    this.isPanelReady = true
                    this.positioningCleanup = autoUpdate(
                        this.$refs.button,
                        this.$refs.panel,
                        () => {
                            const positionGeneration = ++this.positionGeneration

                            computePosition(
                                this.$refs.button,
                                this.$refs.panel,
                                {
                                    placement: 'bottom-start',
                                    middleware: [offset(8), flip(), shift()],
                                },
                            ).then(({ x, y }) => {
                                if (
                                    this.isDestroyed ||
                                    !this.$el.isConnected ||
                                    !this.isOpen() ||
                                    generation !== this.panelGeneration ||
                                    positionGeneration !==
                                        this.positionGeneration
                                ) {
                                    return
                                }

                                Object.assign(this.$refs.panel.style, {
                                    left: `${x}px`,
                                    top: `${y}px`,
                                })
                            })
                        },
                    )

                    if (
                        shouldFocusCalendar &&
                        focusGeneration === this.focusGeneration
                    ) {
                        this.focusCalendarDate(focusGeneration)
                    }
                }),
            )
        },

        closePanel(shouldRestoreFocus = false) {
            this.isPanelOpen = false
            this.isPanelReady = false
            this.panelGeneration++
            this.focusGeneration++
            this.positioningCleanup?.()
            this.positioningCleanup = null
            this.restoreFocusedYear()

            if (
                shouldRestoreFocus &&
                !this.isDestroyed &&
                this.$refs.button.isConnected
            ) {
                this.$refs.button.focus({ preventScroll: true })
            }
        },

        selectDate(day = null) {
            if (day) {
                this.setFocusedDay(day)
            }

            this.focusedDate ??= this.getToday()

            if (this.dateIsDisabled(this.focusedDate)) {
                return
            }

            this.setState(this.focusedDate)

            if (shouldCloseOnDateSelection) {
                this.closePanel(true)
            }
        },

        setDisplayText() {
            const date = this.getSelectedDate()

            if (!date) {
                this.displayText = ''

                return
            }

            // Keep browser-based zone and epoch tokens without letting them normalize calendar components.
            const browserDate = dayjs(this.state)
            const format = (displayFormat || 'YYYY-MM-DDTHH:mm:ssZ').replace(
                /\[[^\]]+]|ZZ|Z|zzz|z|X|x/g,
                (token) =>
                    token.startsWith('[')
                        ? token
                        : `[${browserDate.format(token)}]`,
            )

            this.displayText = date.format(format)
        },

        setMonths() {
            this.months = calendar.months
        },

        setDayLabels() {
            this.dayLabels = fromWeekStart(
                calendar.weekdays.map((weekday) => weekday.charAt(0)),
            )
            this.fullDayLabels = fromWeekStart(calendar.weekdays)
        },

        setupDaysGrid() {
            this.focusedDate ??= this.getToday()

            const month = this.focusedDate.format('YYYY-MM')

            if (this.renderedMonth === month) {
                return
            }

            this.renderedMonth = month
            const emptyDays =
                (this.focusedDate.startOf('month').day() - weekStart + 7) % 7
            const daysInMonth = this.focusedDate.daysInMonth()

            this.weeksInFocusedMonth = Array.from(
                { length: Math.ceil((emptyDays + daysInMonth) / 7) },
                (_, week) =>
                    Array.from({ length: 7 }, (_, column) => {
                        const day = week * 7 + column - emptyDays + 1

                        return day > 0 && day <= daysInMonth ? day : null
                    }),
            )
        },

        setFocusedDay(day) {
            if (this.focusedDate?.date() === day) {
                return
            }

            this.focusedDate = (this.focusedDate ?? this.getToday()).date(day)
        },

        setState(date) {
            if (date === null) {
                this.state = null
                this.setDisplayText()

                return
            }

            if (this.dateIsDisabled(date)) {
                return
            }

            this.state = date.gregorian
                .hour(this.hour ?? 0)
                .minute(this.minute ?? 0)
                .second(this.second ?? 0)
                .format('YYYY-MM-DD HH:mm:ss')

            this.setDisplayText()
        },

        timeInputInvalid(event) {
            const input = event.target

            if (!this.isOpen()) {
                event.preventDefault()
                this.togglePanelVisibility(false)
            }

            if (!this.isPanelReady) {
                event.preventDefault()
            }

            if (!this.hasValidationMessage) {
                this.hasValidationMessage = true
                const generation = this.panelGeneration

                const reportValidity = () => {
                    if (
                        !this.isDestroyed &&
                        input.isConnected &&
                        this.isOpen() &&
                        generation === this.panelGeneration
                    ) {
                        input.reportValidity()
                    }
                    this.hasValidationMessage = false
                }

                this.$nextTick(() => requestAnimationFrame(reportValidity))
            }
        },

        isOpen() {
            return this.isPanelOpen
        },

        /**
         * A number input takes Latin digits only: Chromium drops Persian and Arabic digits as
         * they are typed, and other browsers keep them on screen but report an empty value.
         * So what a Persian keyboard types, pastes or drops into the year and time boxes is
         * rewritten in Latin digits before the browser sees it, and the box keeps its stepper
         * and its own validation. Where the browser has no editing command to insert text at
         * the caret, the digits go at the end of the box. Text another listener has already
         * taken over (the panel-wide script resources/js/filament/latin-digit-input.js) is left
         * to it, so no digit is put in twice.
         */
        handleNumberBeforeInput(event) {
            const input = event.target

            if (
                event.defaultPrevented ||
                !event.cancelable ||
                !(input instanceof HTMLInputElement) ||
                input.type !== 'number'
            ) {
                return
            }

            const text =
                event.data ?? event.dataTransfer?.getData('text/plain') ?? ''

            if (!hasLocalDigits(text)) {
                return
            }

            event.preventDefault()

            const latinText = toLatinDigits(text)

            input.focus({ preventScroll: true })

            if (document.execCommand('insertText', false, latinText)) {
                return
            }

            input.value = `${input.value}${latinText}`
            input.dispatchEvent(new Event('input', { bubbles: true }))
        },

        /**
         * The year and time boxes are Filament's markup, so their listener is added here
         * instead of in the template.
         *
         * @returns {() => void} removes the listener again
         */
        listenToPanelInputs(root) {
            const handleBeforeInput = (event) =>
                this.handleNumberBeforeInput(event)

            root.addEventListener('beforeinput', handleBeforeInput)

            return () =>
                root.removeEventListener('beforeinput', handleBeforeInput)
        },

        /**
         * Looked up through the panel's ref, which is the same from every element a method
         * is called from (`$el` is the calling element, not always the picker).
         */
        getYearInput() {
            return this.$refs.panel?.querySelector(
                '.fi-fo-date-time-picker-year-input',
            )
        },

        yearInputHasFocus() {
            return document.activeElement === this.getYearInput()
        },

        yearIsSupported(year) {
            return year >= calendar.firstYear && year <= calendar.lastYear
        },

        /**
         * A typed year the calendar does not cover (a Gregorian year typed out of habit, a
         * negative number) leaves the month on screen where it is. While the box has the
         * keyboard it says why; once the keyboard has left, it goes back to the year shown.
         */
        refuseFocusedYear() {
            if (!this.yearInputHasFocus()) {
                this.restoreFocusedYear()

                return
            }

            const input = this.getYearInput()

            input.setCustomValidity(calendar.yearRangeMessage)
            input.reportValidity()
        },

        /**
         * Runs when the keyboard leaves the year box. A whole year the calendar covers is
         * already on its way to the calendar through the box's (debounced) model, so it is
         * left alone; anything else gives way to the year of the month on screen.
         */
        settleYearInput() {
            const input = this.getYearInput()

            input.setCustomValidity('')

            if (
                input.value.length === 4 &&
                this.yearIsSupported(+input.value)
            ) {
                return
            }

            this.restoreFocusedYear()
        },

        /**
         * Puts the year of the month on screen back in the year box, so a refused, emptied or
         * half-typed year never stays behind, and never blocks the form from being sent.
         */
        restoreFocusedYear() {
            this.getYearInput()?.setCustomValidity('')

            if (
                this.focusedDate &&
                +this.focusedYear !== this.focusedDate.year()
            ) {
                this.focusedYear = this.focusedDate.year()
            }
        },

        destroy() {
            this.isDestroyed = true
            this.accessibilityObserver?.disconnect()
            this.inputListenersCleanup?.()

            this.closePanel()
        },
    }
}

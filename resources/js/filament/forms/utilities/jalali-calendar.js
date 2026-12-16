/**
 * Solar Hijri (Jalali) calendar for the date picker.
 *
 * The arithmetic is the same algorithm as App\Support\JalaliDate, so a date reads the same
 * in a table, an infolist and a picker. Everything here works on plain calendar numbers and
 * on the Day.js instance it is given; nothing reads the browser's time zone.
 */

const DAYS_BEFORE_GREGORIAN_MONTH = [
    0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334,
]

const GREGORIAN_MONTH_LENGTHS = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]

const FORMAT_TOKENS =
    /\[[^\]]*]|YYYY|YY|MMMM|MMM|MM|M|Do|DD|D|dddd|ddd|dd/g

const divide = (dividend, divisor) => Math.trunc(dividend / divisor)

const pad = (number, length) => String(number).padStart(length, '0')

/**
 * @param {number} year Gregorian year
 * @param {number} month Gregorian month, 1 to 12
 * @param {number} day Gregorian day of the month
 * @returns {[number, number, number]} Jalali year, month (1 to 12) and day
 */
export function toJalali(year, month, day) {
    const leapYear = month > 2 ? year + 1 : year

    let days =
        355666 +
        365 * year +
        divide(leapYear + 3, 4) -
        divide(leapYear + 99, 100) +
        divide(leapYear + 399, 400) +
        day +
        DAYS_BEFORE_GREGORIAN_MONTH[month - 1]

    let jalaliYear = -1595 + 33 * divide(days, 12053)
    days %= 12053

    jalaliYear += 4 * divide(days, 1461)
    days %= 1461

    if (days > 365) {
        jalaliYear += divide(days - 1, 365)
        days = (days - 1) % 365
    }

    if (days < 186) {
        return [jalaliYear, 1 + divide(days, 31), 1 + (days % 31)]
    }

    return [jalaliYear, 7 + divide(days - 186, 30), 1 + ((days - 186) % 30)]
}

/**
 * @param {number} jalaliYear
 * @param {number} jalaliMonth 1 to 12
 * @param {number} jalaliDay
 * @returns {[number, number, number]} Gregorian year, month (1 to 12) and day
 */
export function toGregorian(jalaliYear, jalaliMonth, jalaliDay) {
    jalaliYear += 1595

    let days =
        -355668 +
        365 * jalaliYear +
        divide(jalaliYear, 33) * 8 +
        divide((jalaliYear % 33) + 3, 4) +
        jalaliDay +
        (jalaliMonth < 7
            ? (jalaliMonth - 1) * 31
            : (jalaliMonth - 7) * 30 + 186)

    let year = 400 * divide(days, 146097)
    days %= 146097

    if (days > 36524) {
        days--
        year += 100 * divide(days, 36524)
        days %= 36524

        if (days >= 365) {
            days++
        }
    }

    year += 4 * divide(days, 1461)
    days %= 1461

    if (days > 365) {
        year += divide(days - 1, 365)
        days = (days - 1) % 365
    }

    const isLeap = (year % 4 === 0 && year % 100 !== 0) || year % 400 === 0
    let day = days + 1
    let month = 1

    for (const [index, length] of GREGORIAN_MONTH_LENGTHS.entries()) {
        const monthLength = index === 1 && isLeap ? 29 : length

        if (day <= monthLength) {
            break
        }

        day -= monthLength
        month++
    }

    return [year, month, day]
}

/**
 * The first six months have 31 days, the next five have 30, and Esfand has 30 only in a leap year.
 *
 * @param {number} jalaliYear
 * @param {number} jalaliMonth 1 to 12
 * @returns {number}
 */
export function daysInJalaliMonth(jalaliYear, jalaliMonth) {
    if (jalaliMonth <= 6) {
        return 31
    }

    if (jalaliMonth <= 11) {
        return 30
    }

    const [, month] = toJalali(...toGregorian(jalaliYear, 12, 30))

    return month === 12 ? 30 : 29
}

/**
 * An immutable date and time that answers in Jalali. It wraps a Gregorian Day.js instance
 * (`gregorian`), which stays the single source of truth: read it whenever a value is compared
 * or written back to the form state.
 *
 * Only the Day.js methods the picker and its markup call are mirrored. `month()` counts from 0,
 * as in Day.js.
 */
export class JalaliDateTime {
    /**
     * @param {import('dayjs').Dayjs} gregorian
     * @param {{ months: string[], weekdays: string[] }} names Jalali month names from Farvardin,
     *     and weekday names keyed like Day.js `day()` (0 is Sunday)
     */
    constructor(gregorian, names) {
        this.gregorian = gregorian
        this.names = names
        ;[this.jalaliYear, this.jalaliMonth, this.jalaliDay] = toJalali(
            gregorian.year(),
            gregorian.month() + 1,
            gregorian.date(),
        )
    }

    withGregorian(gregorian) {
        return new JalaliDateTime(gregorian, this.names)
    }

    /**
     * A day past the end of the month is pulled back to the last day, as Day.js does.
     */
    withJalaliDate(jalaliYear, jalaliMonth, jalaliDay) {
        const [year, month, day] = toGregorian(
            jalaliYear,
            jalaliMonth,
            Math.min(jalaliDay, daysInJalaliMonth(jalaliYear, jalaliMonth)),
        )

        return this.withGregorian(
            this.gregorian
                .date(1)
                .year(year)
                .month(month - 1)
                .date(day),
        )
    }

    year(value) {
        if (value === undefined) {
            return this.jalaliYear
        }

        return this.withJalaliDate(value, this.jalaliMonth, this.jalaliDay)
    }

    month(value) {
        if (value === undefined) {
            return this.jalaliMonth - 1
        }

        return this.add(value - (this.jalaliMonth - 1), 'month')
    }

    date(value) {
        if (value === undefined) {
            return this.jalaliDay
        }

        return this.withJalaliDate(this.jalaliYear, this.jalaliMonth, value)
    }

    day() {
        return this.gregorian.day()
    }

    hour(value) {
        if (value === undefined) {
            return this.gregorian.hour()
        }

        return this.withGregorian(this.gregorian.hour(value))
    }

    minute(value) {
        if (value === undefined) {
            return this.gregorian.minute()
        }

        return this.withGregorian(this.gregorian.minute(value))
    }

    second(value) {
        if (value === undefined) {
            return this.gregorian.second()
        }

        return this.withGregorian(this.gregorian.second(value))
    }

    add(amount, unit) {
        if (unit === 'year') {
            return this.withJalaliDate(
                this.jalaliYear + amount,
                this.jalaliMonth,
                this.jalaliDay,
            )
        }

        if (unit === 'month') {
            const months = this.jalaliYear * 12 + this.jalaliMonth - 1 + amount

            return this.withJalaliDate(
                Math.floor(months / 12),
                (((months % 12) + 12) % 12) + 1,
                this.jalaliDay,
            )
        }

        return this.withGregorian(this.gregorian.add(amount, unit))
    }

    subtract(amount, unit) {
        return this.add(-amount, unit)
    }

    startOf(unit) {
        if (unit === 'year') {
            return this.withJalaliDate(this.jalaliYear, 1, 1).startOf('day')
        }

        if (unit === 'month') {
            return this.withJalaliDate(
                this.jalaliYear,
                this.jalaliMonth,
                1,
            ).startOf('day')
        }

        return this.withGregorian(this.gregorian.startOf(unit))
    }

    daysInMonth() {
        return daysInJalaliMonth(this.jalaliYear, this.jalaliMonth)
    }

    /**
     * Year, month, day and weekday tokens are written in Jalali; every other Day.js token
     * (time, zone, epoch) is left to Day.js. Digits stay Latin.
     *
     * @param {string} template a Day.js format
     * @returns {string}
     */
    format(template) {
        return this.gregorian.format(
            template.replace(FORMAT_TOKENS, (token) =>
                token.startsWith('[') ? token : `[${this.formatToken(token)}]`,
            ),
        )
    }

    formatToken(token) {
        switch (token) {
            case 'YYYY':
                return pad(this.jalaliYear, 4)
            case 'YY':
                return pad(this.jalaliYear % 100, 2)
            case 'MMMM':
            case 'MMM':
                return this.names.months[this.jalaliMonth - 1]
            case 'MM':
                return pad(this.jalaliMonth, 2)
            case 'M':
                return String(this.jalaliMonth)
            case 'DD':
                return pad(this.jalaliDay, 2)
            case 'D':
            case 'Do':
                return String(this.jalaliDay)
            case 'dd':
                return this.names.weekdays[this.day()].charAt(0)
            default:
                return this.names.weekdays[this.day()]
        }
    }
}

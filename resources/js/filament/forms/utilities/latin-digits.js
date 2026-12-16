/**
 * Persian (U+06F0 to U+06F9) and Arabic-Indic (U+0660 to U+0669) digits are what the digit
 * row of a Persian or Arabic keyboard types. The form state is kept in Latin digits, and the
 * Persian font draws those as Persian digits, so typed digits are rewritten on the way in.
 */

const LOCAL_DIGIT = /[۰-۹٠-٩]/

const LOCAL_DIGITS = new RegExp(LOCAL_DIGIT.source, 'g')

/**
 * @param {string} text
 * @returns {boolean}
 */
export function hasLocalDigits(text) {
    return LOCAL_DIGIT.test(text)
}

/**
 * Both digit blocks start on a code point that ends in zero, so the last four bits of a
 * digit's code point are its value.
 *
 * @param {string} text
 * @returns {string}
 */
export function toLatinDigits(text) {
    return text.replace(LOCAL_DIGITS, (digit) =>
        String(digit.charCodeAt(0) & 0xf),
    )
}

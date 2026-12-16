/**
 * The digit row of a Persian or Arabic keyboard types Persian (U+06F0 to U+06F9) or
 * Arabic-Indic (U+0660 to U+0669) digits. Stored values stay Latin (the Persian font draws
 * them as Persian), so digits typed, pasted or dropped into a panel input are rewritten to
 * Latin before Livewire or Alpine read them: the listeners run in the capture phase, ahead
 * of wire:model and x-model on the field itself. Text areas, rich editors and password
 * fields are left alone. Loaded inline by a render hook (AppServiceProvider), with no build.
 */
;(() => {
    if (window.bridgeLatinDigitInput) {
        return
    }

    window.bridgeLatinDigitInput = true

    const LOCAL_DIGIT = /[۰-۹٠-٩]/

    const LOCAL_DIGITS = /[۰-۹٠-٩]/g

    const SKIPPED_TYPES = new Set([
        'button',
        'checkbox',
        'color',
        'file',
        'hidden',
        'image',
        'password',
        'radio',
        'range',
        'reset',
        'submit',
    ])

    /**
     * Both digit blocks start on a code point that ends in zero, so the last four bits of a
     * digit's code point are its value. One character becomes one character, so a caret
     * position stays valid after the rewrite.
     *
     * @param {string} text
     * @returns {string}
     */
    const toLatinDigits = (text) =>
        text.replace(LOCAL_DIGITS, (digit) => String(digit.charCodeAt(0) & 0xf))

    /**
     * The Jalali date picker (resources/js/filament/forms/components/jalali-date-time-picker.js)
     * rewrites what is typed into its own year and time boxes. Its root carries the name of its
     * Alpine component (App\Filament\Forms\Components\Concerns\HasJalaliCalendar).
     */
    const OWN_DIGIT_HANDLER = '[x-data^="jalaliDateTimePickerFormComponent("]'

    /**
     * @param {EventTarget | null} element
     * @returns {boolean}
     */
    const isRewrittenInput = (element) =>
        element instanceof HTMLInputElement &&
        !SKIPPED_TYPES.has((element.type || 'text').toLowerCase()) &&
        !element.readOnly &&
        !element.disabled

    /**
     * Typed, pasted or dropped text is rewritten once. An event another listener has already
     * taken over (it called preventDefault() and inserts the text itself), and a number box of
     * the Jalali picker, which rewrites its own digits, are left alone: rewriting them here as
     * well would put every digit in twice.
     *
     * @param {Event} event
     * @returns {boolean}
     */
    const isHandledElsewhere = (event) =>
        event.defaultPrevented ||
        (event.target.type === 'number' &&
            event.target.closest(OWN_DIGIT_HANDLER) !== null)

    /**
     * Inserts the text where the caret is, the way typing would: through the browser's own
     * editing command, so undo keeps working and the usual input events fire. A browser
     * without the command gets the text spliced in and an input event of its own.
     *
     * @param {HTMLInputElement} input
     * @param {string} text
     */
    const insertText = (input, text) => {
        if (document.execCommand && document.execCommand('insertText', false, text)) {
            return
        }

        try {
            input.setRangeText(text, input.selectionStart, input.selectionEnd, 'end')
        } catch {
            input.value += text
        }

        input.dispatchEvent(
            new InputEvent('input', { bubbles: true, inputType: 'insertText', data: text }),
        )
    }

    /**
     * Rewrites a value that already holds local digits (an IME commit, autofill), keeping
     * the caret and the selection where they were.
     *
     * @param {HTMLInputElement} input
     * @returns {boolean} whether the value changed
     */
    const rewriteValue = (input) => {
        if (!LOCAL_DIGIT.test(input.value)) {
            return false
        }

        let start = null
        let end = null

        try {
            start = input.selectionStart
            end = input.selectionEnd
        } catch {}

        input.value = toLatinDigits(input.value)

        if (start !== null && end !== null) {
            try {
                input.setSelectionRange(start, end)
            } catch {}
        }

        return true
    }

    document.addEventListener(
        'beforeinput',
        (event) => {
            const input = event.target

            if (
                !isRewrittenInput(input) ||
                isHandledElsewhere(event) ||
                event.isComposing ||
                !event.cancelable ||
                typeof event.data !== 'string' ||
                !LOCAL_DIGIT.test(event.data)
            ) {
                return
            }

            event.preventDefault()

            insertText(input, toLatinDigits(event.data))
        },
        true,
    )

    document.addEventListener(
        'paste',
        (event) => {
            const input = event.target
            const text = event.clipboardData?.getData('text/plain') ?? ''

            if (
                !isRewrittenInput(input) ||
                isHandledElsewhere(event) ||
                !LOCAL_DIGIT.test(text)
            ) {
                return
            }

            event.preventDefault()

            insertText(input, toLatinDigits(text))
        },
        true,
    )

    document.addEventListener(
        'input',
        (event) => {
            const input = event.target

            if (!isRewrittenInput(input) || event.isComposing) {
                return
            }

            rewriteValue(input)
        },
        true,
    )

    document.addEventListener(
        'compositionend',
        (event) => {
            const input = event.target

            if (isRewrittenInput(input) && rewriteValue(input)) {
                input.dispatchEvent(new Event('input', { bubbles: true }))
            }
        },
        true,
    )
})()

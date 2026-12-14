<?php

namespace App\Support\Pdf;

use App\Support\JalaliDate;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;
use Illuminate\Support\Carbon;
use Webkul\Support\SupportServiceProvider;

/**
 * Gets the HTML of a document ready for dompdf when the language is written right to left
 * (Persian, Arabic). Every PDF of the ERP passes through here once, from RtlPdf::loadHTML().
 * Documents in left-to-right languages never reach this class.
 *
 * What it does, in this order:
 * - table columns are put in right-to-left order and `dir` attributes become CSS `direction`;
 * - one font that has every Persian and Arabic glyph is used for the whole page, upright,
 *   with no letter-spacing (DejaVu Sans has no slanted Arabic letters);
 * - in every piece of text the letters are joined (ArabicJoiner); the order of a line is
 *   fixed later, when dompdf draws it (RtlLayout);
 * - Persian only: dates written as 2026-12-13 become Jalali, and digits become Persian
 *   digits. A PDF is a picture, not data, and it has no web font to draw Latin digits as
 *   Persian ones, so this is the one place where digit characters are replaced.
 */
class RtlHtml
{
    /**
     * Set on the <html> element so the same document is never prepared twice.
     */
    public const PREPARED_ATTRIBUTE = 'data-rtl-pdf';

    /**
     * Digits stay Latin inside these: the text is a code or an identifier someone may type
     * or scan. Add `data-latin-digits` to any other element that needs the same.
     */
    protected const IDENTIFIER_ELEMENTS = '(ancestor::code or ancestor::kbd or ancestor::samp or ancestor::pre or ancestor::var or ancestor::tt'
        .' or ancestor::*[@data-latin-digits] or ancestor::*[contains(concat(" ", normalize-space(@class), " "), " barcode-text ")])';

    /**
     * E-mail addresses and web addresses: left as typed, digits included.
     */
    protected const ADDRESS = '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}|(?:https?:\/\/|www\.)[^\s<>"\']+/u';

    /**
     * A phone number written in groups: «+98 21 8888 1234», «(021) 8888-1234».
     */
    protected const PHONE = '/(?<![\p{L}\p{N}.,\/:\-])\+?\(?\d[\d\s()\-]{5,}\d(?![\p{L}\p{N}.,\/:])/u';

    /**
     * A date as PHP and the database write it: 2026-12-13, optionally with a time.
     */
    protected const ISO_DATE = '/(?<![\p{L}\p{N}\/.:\-])((?:19|20)[0-9]{2})-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])(?:[ T]([01][0-9]|2[0-3]):([0-5][0-9])(?::[0-5][0-9])?)?(?![\p{L}\p{N}\/:\-])/u';

    protected const LEFT_TO_RIGHT_MARK = "\u{200E}";

    protected const PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    protected const LATIN_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /**
     * The rial sign «﷼» is missing from the PDF font, so the word is printed instead.
     *
     * @var array<string, string>
     */
    protected const RIAL = ['fa' => 'ریال', 'ar' => 'ريال'];

    protected const STYLE = '* { font-family: "DejaVu Sans", sans-serif !important; font-style: normal !important; letter-spacing: 0 !important; }';

    protected ?ArabicJoiner $joiner = null;

    public function __construct(protected bool $isPersian) {}

    /**
     * True when the current language is written right to left.
     */
    public static function isNeeded(): bool
    {
        return SupportServiceProvider::isRtl();
    }

    public static function prepare(string $html): string
    {
        return (new static(JalaliDate::isActive()))->run($html);
    }

    protected function run(string $html): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');

        $useInternalErrors = libxml_use_internal_errors(true);

        $loaded = $document->loadHTML('<?xml encoding="UTF-8">'.$html);

        libxml_clear_errors();
        libxml_use_internal_errors($useInternalErrors);

        $root = $document->documentElement;

        if (! $loaded || ! $root instanceof DOMElement || $root->hasAttribute(self::PREPARED_ATTRIBUTE)) {
            return $html;
        }

        $root->setAttribute(self::PREPARED_ATTRIBUTE, '1');

        $xpath = new DOMXPath($document);

        $this->applyDirection($root, $xpath);
        $this->applyFont($document, $root, $xpath);
        $this->reverseTableColumns($xpath);

        foreach ($xpath->query('//text()[not(ancestor::style) and not(ancestor::script) and not(ancestor::title)]') as $node) {
            if ($node instanceof DOMText && trim($node->nodeValue) !== '') {
                $node->nodeValue = $this->text($node->nodeValue, $this->isIdentifier($node, $xpath));
            }
        }

        return preg_replace('/<\?xml[^>]*>\s*/', '', (string) $document->saveHTML()) ?? $html;
    }

    /**
     * dompdf ignores the `dir` attribute but understands the CSS property, which also makes
     * it align text to the right where a view sets no alignment of its own.
     */
    protected function applyDirection(DOMElement $root, DOMXPath $xpath): void
    {
        if (! $root->hasAttribute('dir')) {
            $root->setAttribute('dir', 'rtl');
        }

        foreach ($xpath->query('//*[@dir]') as $element) {
            $direction = strtolower(trim($element->getAttribute('dir')));

            if ($direction === 'rtl' || $direction === 'ltr') {
                $element->setAttribute('style', 'direction: '.$direction.'; '.$element->getAttribute('style'));
            }
        }
    }

    protected function applyFont(DOMDocument $document, DOMElement $root, DOMXPath $xpath): void
    {
        $parent = $xpath->query('//head')->item(0) ?? $xpath->query('//body')->item(0) ?? $root;

        $parent->appendChild($document->createElement('style', self::STYLE));
    }

    /**
     * dompdf always puts the first cell of a row on the left, so the cells of every row are
     * reversed: the first column ends up on the right.
     */
    protected function reverseTableColumns(DOMXPath $xpath): void
    {
        foreach ($xpath->query('//tr') as $row) {
            $cells = [];

            foreach ($row->childNodes as $child) {
                if ($child instanceof DOMElement && in_array(strtolower($child->nodeName), ['td', 'th'], true)) {
                    $cells[] = $child;
                }
            }

            for ($index = count($cells) - 1; $index > 0; $index--) {
                $row->insertBefore($cells[$index], $cells[0]);
            }
        }
    }

    protected function isIdentifier(DOMNode $node, DOMXPath $xpath): bool
    {
        return (bool) $xpath->evaluate('boolean('.self::IDENTIFIER_ELEMENTS.')', $node);
    }

    /**
     * One piece of text between two tags.
     */
    protected function text(string $text, bool $isIdentifier): string
    {
        $locale = $this->isPersian ? 'fa' : 'ar';

        $text = str_replace('﷼', self::RIAL[$locale], $text);

        if ($this->isPersian && ! $isIdentifier) {
            $text = $this->jalaliDates($text);
        }

        if (ArabicJoiner::hasLetters($text)) {
            $text = ($this->joiner ??= new ArabicJoiner)->join($text);
        }

        if ($isIdentifier) {
            return $text;
        }

        $pieces = preg_split(self::ADDRESS, $text) ?: [$text];

        preg_match_all(self::ADDRESS, $text, $addresses);

        $prepared = '';

        foreach ($pieces as $index => $piece) {
            $prepared .= $this->plainText($piece);

            if (isset($addresses[0][$index])) {
                $prepared .= self::LEFT_TO_RIGHT_MARK.$addresses[0][$index].self::LEFT_TO_RIGHT_MARK;
            }
        }

        return $prepared;
    }

    /**
     * Text that is not an address: phone numbers are kept in one left-to-right piece, and in
     * Persian the digits are replaced as the very last step.
     */
    protected function plainText(string $text): string
    {
        $text = preg_replace_callback(
            self::PHONE,
            fn (array $match): string => preg_match_all('/\d/u', $match[0]) >= 7 && preg_match('/[\s()\-]/', $match[0]) === 1
                ? self::LEFT_TO_RIGHT_MARK.$match[0].self::LEFT_TO_RIGHT_MARK
                : $match[0],
            $text,
        ) ?? $text;

        return $this->isPersian ? str_replace(self::LATIN_DIGITS, self::PERSIAN_DIGITS, $text) : $text;
    }

    /**
     * «2026-12-13» becomes «1405/09/22» and «2026-12-13 08:15:00» becomes «1405/09/22 08:15».
     * A time of exactly midnight is what a date-only column prints, so it is dropped.
     */
    protected function jalaliDates(string $text): string
    {
        return preg_replace_callback(self::ISO_DATE, function (array $match): string {
            if (! checkdate((int) $match[2], (int) $match[3], (int) $match[1])) {
                return $match[0];
            }

            $hasTime = isset($match[4]) && ((int) $match[4] !== 0 || (int) $match[5] !== 0);

            $date = Carbon::create((int) $match[1], (int) $match[2], (int) $match[3], (int) ($match[4] ?? 0), (int) ($match[5] ?? 0));

            return JalaliDate::format($date, $hasTime ? 'Y-m-d H:i' : 'Y-m-d');
        }, $text) ?? $text;
    }
}

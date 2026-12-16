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
 * Documents in left-to-right languages only pass through joinLetters(), and only when they
 * hold Persian or Arabic letters.
 *
 * What it does, in this order:
 * - table columns are put in right-to-left order (CSS rules that pick a cell by its place in
 *   the row follow it) and `dir` attributes become CSS `direction`;
 * - one font that has every Persian and Arabic glyph is used for the whole page, upright,
 *   with no letter-spacing (DejaVu Sans has no slanted Arabic letters); cells a document
 *   leaves unaligned start on the right;
 * - an amount stays on one line with its currency («1,234.50 $», «144 عدد»);
 * - in every piece of text the letters are joined (ArabicJoiner); the order of a line is
 *   fixed later, when dompdf draws it (RtlLayout);
 * - list markers are written as text at the start of each item, so they join the line on
 *   the right and are numbered like the rest of the text;
 * - Persian only: dates written as 2026-12-13 become Jalali. Digits are never replaced: the
 *   page font is «DejaVu Sans FaNum» (see RtlPdf), which draws the Latin digit characters
 *   as Persian digits, as IRANYekanX does on screen. So a reference copied out of the PDF
 *   («INV/2026/00042», a postal code, an IBAN) stays Latin, and codes, e-mail addresses and
 *   web addresses are drawn in plain DejaVu Sans with Latin digits.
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
        .' or ancestor::*[@data-latin-digits] or ancestor::*[contains(concat(" ", normalize-space(@class), " "), " barcode-text ")]'
        .' or ancestor::*[contains(concat(" ", normalize-space(@class), " "), " bridge-latin ")])';

    /**
     * A compound selector that names a table cell, with whatever classes, attributes and
     * pseudo-classes follow it: «td:first-child», «th.numeric:last-child».
     */
    protected const CELL_SELECTOR = '/(?<![\w.#\-])t[dh](?=[:.#\[])(?:[.#][\w\-]+|\[[^\]]*\]|:[\w\-]+(?:\([^)]*\))?)+/i';

    /**
     * Once the cells of a row are reversed, the cell that was first is last, so a rule written
     * for the first cell has to name the last one to keep styling the same cell.
     *
     * @var array<string, string>
     */
    protected const MIRRORED_POSITIONS = [
        ':first-child'       => ':last-child',
        ':last-child'        => ':first-child',
        ':nth-child('        => ':nth-last-child(',
        ':nth-last-child('   => ':nth-child(',
        ':first-of-type'     => ':last-of-type',
        ':last-of-type'      => ':first-of-type',
        ':nth-of-type('      => ':nth-last-of-type(',
        ':nth-last-of-type(' => ':nth-of-type(',
    ];

    /**
     * E-mail addresses and web addresses: left as typed, digits included. A web address does
     * not end in the punctuation of the sentence around it («… https://pay.example.com/i/42.»).
     */
    protected const ADDRESS = '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}|(?:https?:\/\/|www\.)[^\s<>"\']*[^\s<>"\'.,;:!?،؛؟)\]]/u';

    /**
     * A phone number written in groups: «+98 21 8888 1234», «(021) 8888-1234».
     */
    protected const PHONE = '/(?<![\p{L}\p{N}.,\/:\-])\+?\(?\d[\d\s()\-]{5,}\d(?![\p{L}\p{N}.,\/:])/u';

    /**
     * A date as PHP and the database write it: 2026-12-13, optionally with a time.
     */
    protected const ISO_DATE = '/(?<![\p{L}\p{N}\/.:\-])((?:19|20)[0-9]{2})-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])(?:[ T]([01][0-9]|2[0-3]):([0-5][0-9])(?::[0-5][0-9])?)?(?![\p{L}\p{N}\/:\-])/u';

    /**
     * The space between an amount and its currency («1,234.50 $», «250,000 ریال», «10 USD»),
     * or between a cell's lone number and the one short word after it («144 عدد»).
     */
    protected const AMOUNT_SPACE = '/(?<=[0-9]) (?=(?:\p{Sc}|ریال|ريال|تومان|[A-Z]{3})(?![\p{L}\p{N}]))|(?<=\p{Sc}) (?=[\x{200E}\x{200F}\-]*[0-9])|^(\s*[\x{200E}\x{200F}\-+]*[0-9][0-9.,]*) (?=[^\s0-9]{1,12}\s*$)/u';

    protected const NO_BREAK_SPACE = "\u{00A0}";

    protected const LEFT_TO_RIGHT_MARK = "\u{200E}";

    /**
     * The markers of a bulleted list, by how deep the list is nested.
     */
    protected const BULLETS = ['•', '◦', '▪'];

    /**
     * Inline elements that a list item's text may start in; the marker goes inside the first
     * of them, so it shares the line and the paragraph of the item's text.
     */
    protected const MARKER_HOSTS = ['p', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 'a', 'small'];

    /**
     * The rial sign «﷼» is missing from the PDF font, so the word is printed instead.
     *
     * @var array<string, string>
     */
    protected const RIAL = ['fa' => 'ریال', 'ar' => 'ريال'];

    protected const STYLE = '* { font-family: "DejaVu Sans", sans-serif !important; font-style: normal !important; letter-spacing: 0 !important; }'
        .' li { list-style-type: none !important; }';

    /**
     * Persian pages use the copy of DejaVu Sans that draws digits as Persian (RtlPdf registers
     * it). Codes, identifiers and addresses keep the plain font and so their Latin digits.
     */
    protected const PERSIAN_STYLE = '* { font-family: "'.RtlPdf::PERSIAN_DIGIT_FONT.'", "DejaVu Sans", sans-serif !important; font-style: normal !important; letter-spacing: 0 !important; }'
        .' li { list-style-type: none !important; }'
        .' code, code *, kbd, kbd *, samp, samp *, pre, pre *, var, var *, tt, tt *, [data-latin-digits], [data-latin-digits] *,'
        .' .barcode-text, .barcode-text *, .bridge-latin, .bridge-latin * { font-family: "DejaVu Sans", sans-serif !important; }';

    /**
     * dompdf's own stylesheet aligns every table to the left (an old browser quirk), so text
     * in a cell that the document leaves unaligned would start on the wrong side, and it
     * indents lists on the left. These rules go first in the document, so any alignment or
     * indent the document sets still wins.
     */
    protected const TABLE_STYLE = 'table { text-align: right; } table[dir="ltr"], [dir="ltr"] table { text-align: left; }'
        .' ul, ol { padding-left: 0; padding-right: 40px; }';

    /**
     * Logical alignment written inline by a view or a rich-text editor, turned into the side it
     * means in a right-to-left document; dompdf only knows left and right.
     *
     * @var array<string, string>
     */
    protected const LOGICAL_ALIGNMENT = ['start' => 'right', 'end' => 'left'];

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

    /**
     * For a document in a left-to-right language that holds Persian or Arabic text (a name,
     * an address): only the letters are joined, nothing else in the document changes. Their
     * words are put in reading order when dompdf draws the lines (RtlLayout).
     */
    public static function joinLetters(string $html): string
    {
        $document = static::parse($html);

        if ($document === null) {
            return $html;
        }

        $joiner = new ArabicJoiner;

        foreach ((new DOMXPath($document))->query('//text()[not(ancestor::style) and not(ancestor::script) and not(ancestor::title)]') as $node) {
            if ($node instanceof DOMText && ArabicJoiner::hasLetters($node->nodeValue)) {
                $node->nodeValue = $joiner->join($node->nodeValue);
            }
        }

        return static::serialize($document) ?? $html;
    }

    protected static function parse(string $html): ?DOMDocument
    {
        $document = new DOMDocument('1.0', 'UTF-8');

        $useInternalErrors = libxml_use_internal_errors(true);

        $loaded = $document->loadHTML('<?xml encoding="UTF-8">'.$html);

        libxml_clear_errors();
        libxml_use_internal_errors($useInternalErrors);

        return $loaded && $document->documentElement instanceof DOMElement ? $document : null;
    }

    protected static function serialize(DOMDocument $document): ?string
    {
        return preg_replace('/<\?xml[^>]*>\s*/', '', (string) $document->saveHTML());
    }

    protected function run(string $html): string
    {
        $document = static::parse($html);

        $root = $document?->documentElement;

        if (! $root instanceof DOMElement || $root->hasAttribute(self::PREPARED_ATTRIBUTE)) {
            return $html;
        }

        $root->setAttribute(self::PREPARED_ATTRIBUTE, '1');

        $xpath = new DOMXPath($document);

        $this->applyDirection($root, $xpath);
        $this->applyLogicalAlignment($xpath);
        $this->mirrorCellSelectors($xpath);

        if ($this->isPersian) {
            $this->dropDocumentFonts($xpath);
        }

        $this->applyFont($document, $root, $xpath);
        $this->reverseTableColumns($xpath);
        $this->writeListMarkers($document, $xpath);

        $nodes = iterator_to_array($xpath->query('//text()[not(ancestor::style) and not(ancestor::script) and not(ancestor::title)]'));

        foreach ($nodes as $node) {
            if ($node instanceof DOMText && trim($node->nodeValue) !== '') {
                $this->replaceText($document, $node, $this->text($node->nodeValue, $this->isIdentifier($node, $xpath)));
            }
        }

        return static::serialize($document) ?? $html;
    }

    /**
     * Puts the prepared pieces of one text in place of the original. In Persian an address is
     * wrapped in an element marked `data-latin-digits`, so it is drawn with Latin digits.
     *
     * @param  list<array{text: string, isAddress: bool}>  $pieces
     */
    protected function replaceText(DOMDocument $document, DOMText $node, array $pieces): void
    {
        $hasAddress = $this->isPersian && in_array(true, array_column($pieces, 'isAddress'), true);

        if (! $hasAddress) {
            $node->nodeValue = implode('', array_column($pieces, 'text'));

            return;
        }

        $fragment = $document->createDocumentFragment();

        foreach ($pieces as $piece) {
            if ($piece['text'] === '') {
                continue;
            }

            if ($piece['isAddress']) {
                $span = $document->createElement('span');
                $span->setAttribute('data-latin-digits', '1');
                $span->appendChild($document->createTextNode($piece['text']));
                $fragment->appendChild($span);
            } else {
                $fragment->appendChild($document->createTextNode($piece['text']));
            }
        }

        $node->parentNode?->replaceChild($fragment, $node);
    }

    /**
     * «text-align: start» and «end», which views and the rich-text editor write inline, mean
     * right and left in a right-to-left document.
     */
    protected function applyLogicalAlignment(DOMXPath $xpath): void
    {
        foreach ($xpath->query('//*[contains(@style, "text-align")]') as $element) {
            $style = $element->getAttribute('style');

            $aligned = preg_replace_callback(
                '/(text-align\s*:\s*)(start|end)\b/i',
                fn (array $match): string => $match[1].self::LOGICAL_ALIGNMENT[strtolower($match[2])],
                $style,
            );

            if ($aligned !== null && $aligned !== $style) {
                $element->setAttribute('style', $aligned);
            }
        }
    }

    /**
     * dompdf draws a list marker on the left of a right-to-left item, after its text, and
     * numbers an ordered list with Latin figures. So the markers are switched off (STYLE) and
     * written as text at the start of each item instead: «• » for a bulleted item, «1. »,
     * «2. » … for a numbered one (counting from the list's `start` and any item's `value`).
     */
    protected function writeListMarkers(DOMDocument $document, DOMXPath $xpath): void
    {
        foreach ($xpath->query('//ul | //ol') as $list) {
            if (! $list instanceof DOMElement) {
                continue;
            }

            $isOrdered = strtolower($list->nodeName) === 'ol';
            $number = $list->hasAttribute('start') ? (int) $list->getAttribute('start') : 1;
            $depth = (int) $xpath->evaluate('count(ancestor::ul | ancestor::ol)', $list);

            foreach ($list->childNodes as $item) {
                if (! $item instanceof DOMElement || strtolower($item->nodeName) !== 'li') {
                    continue;
                }

                if ($item->hasAttribute('value')) {
                    $number = (int) $item->getAttribute('value');
                }

                $marker = $isOrdered ? $number.'. ' : self::BULLETS[$depth % count(self::BULLETS)].' ';

                $host = $this->markerHost($item);
                $host->insertBefore($document->createTextNode($marker), $host->firstChild);

                $number++;
            }
        }
    }

    /**
     * The element whose text comes first in a list item: the item itself, or the paragraph
     * (or inline element) its text starts in.
     */
    protected function markerHost(DOMElement $item): DOMElement
    {
        $host = $item;

        while (true) {
            $first = null;

            foreach ($host->childNodes as $child) {
                if ($child instanceof DOMText && trim($child->nodeValue) === '') {
                    continue;
                }

                $first = $child;

                break;
            }

            if (! $first instanceof DOMElement || ! in_array(strtolower($first->nodeName), self::MARKER_HOSTS, true)) {
                return $host;
            }

            $host = $first;
        }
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

    /**
     * Many views name «DejaVu Sans» with !important on element selectors («td, div, span»),
     * which would beat the page font of a Persian document (the Persian-digit copy) and the
     * plain font of its codes. The document's own font families are removed, so PERSIAN_STYLE
     * alone decides which of the two fonts each element uses.
     */
    protected function dropDocumentFonts(DOMXPath $xpath): void
    {
        $declaration = '/font-family\s*:[^;{}]*;?/i';

        foreach ($xpath->query('//style') as $style) {
            $css = $style->textContent;
            $stripped = preg_replace($declaration, '', $css);

            if ($stripped !== null && $stripped !== $css) {
                $style->textContent = $stripped;
            }
        }

        foreach ($xpath->query('//*[contains(@style, "font-family")]') as $element) {
            $element->setAttribute('style', preg_replace($declaration, '', $element->getAttribute('style')) ?? $element->getAttribute('style'));
        }
    }

    protected function applyFont(DOMDocument $document, DOMElement $root, DOMXPath $xpath): void
    {
        $parent = $xpath->query('//head')->item(0) ?? $xpath->query('//body')->item(0) ?? $root;

        $parent->insertBefore($document->createElement('style', self::TABLE_STYLE), $parent->firstChild);
        $parent->appendChild($document->createElement('style', $this->isPersian ? self::PERSIAN_STYLE : self::STYLE));
    }

    /**
     * Rules that pick a cell by its place in the row («.items-table td:first-child { width:
     * 40% }») are rewritten to pick it from the other end, because reverseTableColumns() turns
     * every row around. Only selectors written on `td` or `th` change; `tr:nth-child(even)`
     * stays, since rows keep their order. A rule that reaches a cell through a class alone
     * («.first-column:first-child») cannot be recognised and is left as written.
     */
    protected function mirrorCellSelectors(DOMXPath $xpath): void
    {
        foreach ($xpath->query('//style') as $style) {
            $css = $style->textContent;

            $mirrored = preg_replace_callback(
                '/[^{}]+(?=\{)/',
                fn (array $prelude): string => preg_replace_callback(
                    self::CELL_SELECTOR,
                    fn (array $cell): string => strtr($cell[0], self::MIRRORED_POSITIONS),
                    $prelude[0],
                ) ?? $prelude[0],
                $css,
            );

            if ($mirrored !== null && $mirrored !== $css) {
                $style->textContent = $mirrored;
            }
        }
    }

    /**
     * dompdf always puts the first cell of a row on the left, so the cells of every row are
     * reversed: the first column ends up on the right. A table marked left to right (`dir`
     * on the table or on an element around it) keeps its columns as written. Note that only
     * positional selectors are mirrored (see mirrorCellSelectors()); a sibling combinator on
     * cells such as «td + td» still reaches the cell that now stands on the other side.
     */
    protected function reverseTableColumns(DOMXPath $xpath): void
    {
        $nearestDirection = 'ancestor-or-self::*[@dir="ltr" or @dir="rtl" or @dir="LTR" or @dir="RTL"][1]';

        foreach ($xpath->query('//tr') as $row) {
            $direction = $xpath->query('ancestor::table[1]/'.$nearestDirection, $row)->item(0);

            if ($direction instanceof DOMElement && strtolower($direction->getAttribute('dir')) === 'ltr') {
                continue;
            }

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
     * One piece of text between two tags, in pieces: the addresses in it are kept apart, so
     * they can be drawn with Latin digits.
     *
     * @return list<array{text: string, isAddress: bool}>
     */
    protected function text(string $text, bool $isIdentifier): array
    {
        $locale = $this->isPersian ? 'fa' : 'ar';

        $text = str_replace('﷼', self::RIAL[$locale], $text);

        if (! $isIdentifier) {
            $text = $this->keepAmountsTogether($text);
        }

        if ($this->isPersian && ! $isIdentifier) {
            $text = $this->jalaliDates($text);
        }

        if (ArabicJoiner::hasLetters($text)) {
            $text = ($this->joiner ??= new ArabicJoiner)->join($text);
        }

        if ($isIdentifier) {
            return [['text' => $text, 'isAddress' => false]];
        }

        $pieces = preg_split(self::ADDRESS, $text) ?: [$text];

        preg_match_all(self::ADDRESS, $text, $addresses);

        $prepared = [];

        foreach ($pieces as $index => $piece) {
            $prepared[] = ['text' => $this->plainText($piece), 'isAddress' => false];

            if (isset($addresses[0][$index])) {
                $prepared[] = ['text' => self::LEFT_TO_RIGHT_MARK.$addresses[0][$index].self::LEFT_TO_RIGHT_MARK, 'isAddress' => true];
            }
        }

        return $prepared;
    }

    /**
     * Text that is not an address: phone numbers are kept in one left-to-right piece.
     */
    protected function plainText(string $text): string
    {
        return preg_replace_callback(
            self::PHONE,
            fn (array $match): string => preg_match_all('/\d/u', $match[0]) >= 7 && preg_match('/[\s()\-]/', $match[0]) === 1
                ? self::LEFT_TO_RIGHT_MARK.$match[0].self::LEFT_TO_RIGHT_MARK
                : $match[0],
            $text,
        ) ?? $text;
    }

    /**
     * An amount and its currency must not be printed on two lines: the right-to-left column is
     * narrower once the words are joined, and «۲,۴۶۹,۱۳۵.۰۰» with «$» on the next line reads as
     * two values. The space between them becomes a no-break space.
     */
    protected function keepAmountsTogether(string $text): string
    {
        return preg_replace_callback(
            self::AMOUNT_SPACE,
            fn (array $match): string => ($match[1] ?? '').self::NO_BREAK_SPACE,
            $text,
        ) ?? $text;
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

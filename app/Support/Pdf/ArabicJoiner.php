<?php

namespace App\Support\Pdf;

use ArPHP\I18N\Arabic;
use Throwable;

/**
 * dompdf draws one glyph per character and knows nothing about Arabic script, so letters have
 * to be swapped for their joined shapes before the HTML reaches it. The shapes come from
 * ar-php's own table. ar-php alone only recognises Arabic (U+0600 to U+067F), so the Persian
 * letters «چ ژ ک گ ی» broke every word they appeared in, and it has no shapes for «ک» at all.
 */
class ArabicJoiner extends Arabic
{
    /**
     * A word, or a piece of one: letters, their marks, the kashida and the zero-width
     * (non-)joiner. Digits, spaces and punctuation are not part of a run, so they are never
     * touched here.
     */
    protected const RUN = '/[\x{0621}-\x{065F}\x{066E}-\x{06D3}\x{06D5}-\x{06EF}\x{06FA}-\x{06FF}\x{200C}\x{200D}]+/u';

    protected const ZERO_WIDTH_JOINERS = ["\u{200C}", "\u{200D}"];

    public function __construct()
    {
        parent::__construct();

        $this->addGlyphs('ک', 'FB8EFB8FFB90FB91');
        $this->addGlyphs('ۀ', 'FBA4FBA5FBA4FBA5', false);
    }

    /**
     * ar-php asks this method where the Arabic parts of a string are. Here every string is
     * one run found by RUN, so the answer is always "all of it"; that is what makes the
     * Persian letters count. The parameters stay untyped because the parent's are.
     *
     * @param  string  $str
     * @param  bool  $html
     * @return array<int, int>
     */
    public function arIdentify($str, $html = true): array
    {
        return $str === '' ? [] : [0, strlen($str)];
    }

    public static function hasLetters(string $text): bool
    {
        return preg_match(self::RUN, $text) === 1;
    }

    /**
     * Joins the letters of every word and keeps the text in reading order (first letter
     * first). Turning the text around for display is BidiText's job, after dompdf has
     * broken the lines.
     */
    public function join(string $text): string
    {
        return preg_replace_callback(self::RUN, fn (array $match): string => $this->joinRun($match[0]), $text) ?? $text;
    }

    /**
     * ar-php returns the run in display order (last letter first), so it is turned back.
     * A word ar-php cannot handle is printed unjoined instead of failing the whole PDF.
     */
    protected function joinRun(string $run): string
    {
        try {
            $joined = implode('', array_reverse(mb_str_split($this->utf8Glyphs($run, PHP_INT_MAX, false, true))));
        } catch (Throwable) {
            $joined = $run;
        }

        return str_replace(self::ZERO_WIDTH_JOINERS, '', $joined);
    }
}

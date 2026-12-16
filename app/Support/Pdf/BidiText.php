<?php

namespace App\Support\Pdf;

use IntlChar;

/**
 * Puts one line of mixed Persian/Arabic and Latin text into the order it is drawn in, left to
 * right, because dompdf can only draw that way. It follows the Unicode bidirectional
 * algorithm (UAX #9) for plain text without embeddings, with two deliberate differences so
 * that numbers survive on an invoice:
 *
 * - a «+» or «-» between two digits, or right in front of a number, belongs to the number, so
 *   «2026-12-13», «10-12» and «-1,234.50» are never turned around;
 * - the caller leaves text without any right-to-left letter alone (see RtlLayout).
 */
class BidiText
{
    /**
     * @var array<int, string>
     */
    protected const CLASSES = [
        IntlChar::CHAR_DIRECTION_LEFT_TO_RIGHT              => 'L',
        IntlChar::CHAR_DIRECTION_RIGHT_TO_LEFT              => 'R',
        IntlChar::CHAR_DIRECTION_RIGHT_TO_LEFT_ARABIC       => 'AL',
        IntlChar::CHAR_DIRECTION_EUROPEAN_NUMBER            => 'EN',
        IntlChar::CHAR_DIRECTION_ARABIC_NUMBER              => 'AN',
        IntlChar::CHAR_DIRECTION_EUROPEAN_NUMBER_SEPARATOR  => 'ES',
        IntlChar::CHAR_DIRECTION_EUROPEAN_NUMBER_TERMINATOR => 'ET',
        IntlChar::CHAR_DIRECTION_COMMON_NUMBER_SEPARATOR    => 'CS',
        IntlChar::CHAR_DIRECTION_DIR_NON_SPACING_MARK       => 'NSM',
        IntlChar::CHAR_DIRECTION_BOUNDARY_NEUTRAL           => 'NSM',
        IntlChar::CHAR_DIRECTION_WHITE_SPACE_NEUTRAL        => 'ON',
        IntlChar::CHAR_DIRECTION_BLOCK_SEPARATOR            => 'ON',
        IntlChar::CHAR_DIRECTION_SEGMENT_SEPARATOR          => 'ON',
        IntlChar::CHAR_DIRECTION_OTHER_NEUTRAL              => 'ON',
    ];

    /**
     * Invisible direction marks. They steer the order (PersianMoney and RtlHtml add them)
     * and are dropped from what is drawn.
     */
    protected const MARKS = '/[\x{200E}\x{200F}\x{061C}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u';

    /**
     * Right-to-left letters and digits, and the two marks that say "right to left from here".
     */
    protected const RIGHT_TO_LEFT = '/[\x{0590}-\x{08FF}\x{FB1D}-\x{FDFF}\x{FE70}-\x{FEFC}\x{200F}\x{061C}]/u';

    public static function hasRightToLeft(string $text): bool
    {
        return preg_match(self::RIGHT_TO_LEFT, $text) === 1;
    }

    public static function withoutMarks(string $text): string
    {
        return preg_replace(self::MARKS, '', $text) ?? $text;
    }

    /**
     * @param  bool  $rightToLeft  the direction of the paragraph the line belongs to
     */
    public static function toVisual(string $text, bool $rightToLeft = true): string
    {
        $characters = mb_str_split($text);

        if ($characters === []) {
            return '';
        }

        return static::reorder($characters, static::levels(static::classesOf($characters), $rightToLeft, $characters));
    }

    /**
     * Puts characters whose levels are already known in the order they are drawn: rule L2,
     * brackets mirrored on right-to-left levels, direction marks dropped. The levels may come
     * from a longer text than these characters (a whole line), which is how a piece of a line
     * gets the order its neighbours give it.
     *
     * @param  array<int, string>  $characters  in reading order
     * @param  array<int, int>  $levels  one level per character
     */
    public static function reorder(array $characters, array $levels): string
    {
        $characters = array_values($characters);
        $levels = array_values($levels);

        $visual = '';

        foreach (static::visualOrder($levels) as $index) {
            $character = $characters[$index];

            if (preg_match(self::MARKS, $character) === 1) {
                continue;
            }

            $visual .= $levels[$index] % 2 === 1 ? (string) IntlChar::charMirror($character) : $character;
        }

        return $visual;
    }

    /**
     * The bidirectional class of every character.
     *
     * @param  array<int, string>  $characters
     * @return array<int, string>
     */
    public static function classesOf(array $characters): array
    {
        return array_map(static::classOf(...), array_values($characters));
    }

    /**
     * The embedding level of every item: even levels read left to right, odd levels right to
     * left. Rules W1 to W7, N0 (when the characters are given), N1, N2, I1 and I2 of UAX #9,
     * plus the sign rule described above.
     *
     * @param  array<int, string>  $classes  one bidirectional class per item, in reading order
     * @param  array<int, string>|null  $characters  the items themselves, so brackets can be paired
     * @return array<int, int>
     */
    public static function levels(array $classes, bool $rightToLeft = true, ?array $characters = null): array
    {
        $classes = array_values($classes);
        $count = count($classes);
        $base = $rightToLeft ? 'R' : 'L';

        $previous = $base;
        $strong = $base;

        for ($index = 0; $index < $count; $index++) {
            if ($classes[$index] === 'NSM') {
                $classes[$index] = $previous;
            } elseif ($classes[$index] === 'EN' && $strong === 'AL') {
                $classes[$index] = 'AN';
            }

            if (in_array($classes[$index], ['L', 'R', 'AL'], true)) {
                $strong = $classes[$index];
            }

            $previous = $classes[$index];
        }

        $isNumber = fn (int $index): bool => $index >= 0 && $index < $count && in_array($classes[$index], ['EN', 'AN'], true);

        for ($index = 0; $index < $count; $index++) {
            if ($classes[$index] === 'AL') {
                $classes[$index] = 'R';
            } elseif ($classes[$index] === 'ES' && $isNumber($index + 1)) {
                $classes[$index] = $classes[$index + 1];
            } elseif ($classes[$index] === 'CS' && $isNumber($index - 1) && $isNumber($index + 1) && $classes[$index - 1] === $classes[$index + 1]) {
                $classes[$index] = $classes[$index + 1];
            }
        }

        for ($index = 0; $index < $count; $index++) {
            if ($classes[$index] !== 'ET') {
                continue;
            }

            $end = $index;

            while ($end + 1 < $count && $classes[$end + 1] === 'ET') {
                $end++;
            }

            $becomes = (($classes[$index - 1] ?? null) === 'EN' || ($classes[$end + 1] ?? null) === 'EN') ? 'EN' : 'ON';

            for ($position = $index; $position <= $end; $position++) {
                $classes[$position] = $becomes;
            }

            $index = $end;
        }

        $strong = $base;

        for ($index = 0; $index < $count; $index++) {
            if ($classes[$index] === 'ES' || $classes[$index] === 'CS') {
                $classes[$index] = 'ON';
            } elseif ($classes[$index] === 'EN' && $strong === 'L') {
                $classes[$index] = 'L';
            } elseif ($classes[$index] === 'L' || $classes[$index] === 'R') {
                $strong = $classes[$index];
            }
        }

        if ($characters !== null) {
            $classes = static::pairBrackets($classes, array_values($characters), $base);
        }

        $direction = fn (int $index): string => match (true) {
            $index < 0, $index >= $count => $base,
            $classes[$index] === 'L' => 'L',
            default                  => 'R',
        };

        for ($index = 0; $index < $count; $index++) {
            if ($classes[$index] !== 'ON') {
                continue;
            }

            $end = $index;

            while ($end + 1 < $count && $classes[$end + 1] === 'ON') {
                $end++;
            }

            $becomes = $direction($index - 1) === $direction($end + 1) ? $direction($index - 1) : $base;

            for ($position = $index; $position <= $end; $position++) {
                $classes[$position] = $becomes;
            }

            $index = $end;
        }

        return array_map(fn (string $class): int => match ($class) {
            'L'     => $rightToLeft ? 2 : 0,
            'R'     => 1,
            default => 2,
        }, $classes);
    }

    /**
     * Rule L2 of UAX #9: from the highest level down to the lowest odd one, every stretch of
     * items at that level or higher is reversed.
     *
     * @param  array<int, int>  $levels
     * @return array<int, int> the indexes of $levels in the order they are drawn, left to right
     */
    public static function visualOrder(array $levels): array
    {
        $levels = array_values($levels);
        $order = array_keys($levels);
        $count = count($levels);

        if ($count === 0) {
            return [];
        }

        $odd = array_filter($levels, fn (int $level): bool => $level % 2 === 1);

        if ($odd === []) {
            return $order;
        }

        for ($level = max($levels); $level >= min($odd); $level--) {
            for ($start = 0; $start < $count; $start++) {
                if ($levels[$order[$start]] < $level) {
                    continue;
                }

                $end = $start;

                while ($end + 1 < $count && $levels[$order[$end + 1]] >= $level) {
                    $end++;
                }

                array_splice($order, $start, $end - $start + 1, array_reverse(array_slice($order, $start, $end - $start + 1)));

                $start = $end;
            }
        }

        return $order;
    }

    /**
     * Rule N0 of UAX #9: the two brackets of a pair take one direction, so «(3 متری)» after a
     * Latin word stays one unit. A pair with a letter of the paragraph's direction inside
     * takes that direction; a pair with only letters of the other direction inside takes it
     * when the text before the pair has it too.
     *
     * @param  array<int, string>  $classes  resolved by rules W1 to W7
     * @param  array<int, string>  $characters
     * @return array<int, string>
     */
    protected static function pairBrackets(array $classes, array $characters, string $base): array
    {
        $pairs = [];
        $open = [];

        foreach ($characters as $index => $character) {
            if ($classes[$index] !== 'ON') {
                continue;
            }

            $type = IntlChar::getIntPropertyValue($character, IntlChar::PROPERTY_BIDI_PAIRED_BRACKET_TYPE);

            if ($type === IntlChar::BPT_OPEN && count($open) < 63) {
                $open[] = [IntlChar::getBidiPairedBracket($character), $index];
            } elseif ($type === IntlChar::BPT_CLOSE) {
                for ($depth = count($open) - 1; $depth >= 0; $depth--) {
                    if ($open[$depth][0] === $character) {
                        $pairs[$open[$depth][1]] = $index;

                        array_splice($open, $depth);

                        break;
                    }
                }
            }
        }

        ksort($pairs);

        $strongOf = fn (string $class): ?string => match ($class) {
            'L'             => 'L',
            'R', 'EN', 'AN' => 'R',
            default         => null,
        };

        foreach ($pairs as $opening => $closing) {
            $inside = null;

            for ($index = $opening + 1; $index < $closing && $inside !== $base; $index++) {
                $inside = $strongOf($classes[$index]) ?? $inside;
            }

            if ($inside === null) {
                continue;
            }

            if ($inside !== $base) {
                $before = $base;

                for ($index = $opening - 1; $index >= 0; $index--) {
                    if (($found = $strongOf($classes[$index])) !== null) {
                        $before = $found;

                        break;
                    }
                }

                $inside = $before === $inside ? $inside : $base;
            }

            $classes[$opening] = $classes[$closing] = $inside;
        }

        return $classes;
    }

    protected static function classOf(string $character): string
    {
        return self::CLASSES[IntlChar::charDirection($character)] ?? 'NSM';
    }
}

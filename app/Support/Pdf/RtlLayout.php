<?php

namespace App\Support\Pdf;

use Dompdf\Dompdf;
use Dompdf\Frame;
use Dompdf\FrameDecorator\AbstractFrameDecorator;
use Dompdf\FrameDecorator\Block;
use Dompdf\FrameDecorator\Text;
use Dompdf\LineBox;
use Dompdf\Positioner\Inline as InlinePositioner;
use WeakMap;

/**
 * dompdf lays every line out left to right. This class turns the lines of a right-to-left
 * document around after dompdf has broken them, just before each one is drawn: the pieces of
 * a line swap places and the text inside each piece is put in display order. Doing it at
 * this point, and not in the HTML, is what keeps a wrapped paragraph readable from its first
 * line down.
 */
class RtlLayout
{
    /**
     * Stands in for a piece of a line that has no text of its own (an image, an inline block)
     * when the line is ordered; it is neutral, like a browser's object replacement character.
     */
    protected const OBJECT = "\u{FFFC}";

    /**
     * Frames already turned around; a frame that is drawn on more than one page (a fixed
     * header) must not be reversed twice.
     *
     * @var WeakMap<Frame, bool>
     */
    protected WeakMap $done;

    public function __construct()
    {
        $this->done = new WeakMap;
    }

    /**
     * Adds the reordering to a dompdf instance and keeps the callbacks it already has.
     */
    public static function attach(Dompdf $dompdf): void
    {
        $layout = new static;

        $callbacks = [['event' => 'begin_frame', 'f' => $layout->beforeFrame(...)]];

        foreach ($dompdf->getCallbacks() as $event => $functions) {
            foreach ($functions as $function) {
                $callbacks[] = ['event' => $event, 'f' => $function];
            }
        }

        $dompdf->setCallbacks($callbacks);
    }

    /**
     * dompdf calls this for every frame right before it draws it, a block before the text
     * inside it.
     */
    public function beforeFrame(Frame $frame): void
    {
        if (isset($this->done[$frame])) {
            return;
        }

        $this->done[$frame] = true;

        if ($frame instanceof Text) {
            $this->orderText($frame);
        } elseif ($frame instanceof Block && $this->isRightToLeft($frame)) {
            foreach ($frame->get_line_boxes() as $line) {
                $this->mirrorLine($line);
            }
        }
    }

    /**
     * Text without a right-to-left letter is drawn exactly as it is written, so an amount, a
     * date or a phone number on its own never changes.
     */
    protected function orderText(Text $frame): void
    {
        $text = $frame->get_text();

        if (BidiText::hasRightToLeft($text)) {
            $frame->set_text(BidiText::toVisual($text, $this->isRightToLeft($frame)));
        } elseif ($text !== ($plain = BidiText::withoutMarks($text))) {
            $frame->set_text($plain);
        }
    }

    /**
     * One line is ordered as a whole, character by character, the way a browser orders it:
     * the pieces of the line (a bold word, a link, the text around them) then take the places
     * their characters get, and the text inside each piece is put in the order its
     * neighbours give it. So «4. <b>Dell</b> XPS 15 لپ‌تاپ» reads from the number on the right,
     * and Latin words that follow each other keep their own order. A line without any
     * right-to-left character is left as it is (see orderText()).
     */
    protected function mirrorLine(LineBox $line): void
    {
        $frames = array_values(array_filter(
            $line->get_frames(),
            fn (AbstractFrameDecorator $frame): bool => $frame->get_positioner() instanceof InlinePositioner,
        ));

        $isRightToLeft = false;
        $characters = [];
        $classes = [];

        foreach ($frames as $index => $frame) {
            $text = $frame instanceof Text ? $frame->get_text() : '';

            $isRightToLeft = $isRightToLeft || BidiText::hasRightToLeft($text);

            $characters[$index] = $text === '' ? [self::OBJECT] : mb_str_split($text);

            array_push($classes, ...BidiText::classesOf($characters[$index]));
        }

        if (! $isRightToLeft) {
            return;
        }

        $levels = BidiText::levels($classes, true, array_merge(...$characters));
        $positions = array_flip(BidiText::visualOrder($levels));

        ksort($positions);

        $pieces = [];
        $offset = 0;

        foreach ($frames as $index => $frame) {
            $length = count($characters[$index]);

            array_push($pieces, ...$this->piecesOf(
                $frame,
                $line,
                $characters[$index],
                array_slice($levels, $offset, $length),
                array_slice($positions, $offset, $length),
            ));

            $offset += $length;
        }

        foreach ($pieces as $piece) {
            if ($piece['frame'] instanceof Text && $piece['frame']->get_text() !== '') {
                $this->done[$piece['frame']] = true;

                $piece['frame']->set_text(BidiText::reorder($piece['characters'], $piece['levels']));
            }
        }

        if (count($pieces) > 1) {
            $this->placePieces(array_column($pieces, 'frame'), array_column($pieces, 'place'));
        }
    }

    /**
     * A piece of text whose characters do not end up next to each other is cut where they part,
     * so each part can go to its own place: in «<b>Dell XPS</b> 15 مدل» the «15» belongs right
     * after «XPS» and «مدل» at the far end of the line.
     *
     * @param  array<int, string>  $characters
     * @param  array<int, int>  $levels
     * @param  array<int, int>  $positions  where each character is drawn, counted from the left
     * @return array<int, array{frame: AbstractFrameDecorator, characters: array<int, string>, levels: array<int, int>, place: float}>
     */
    protected function piecesOf(AbstractFrameDecorator $frame, LineBox $line, array $characters, array $levels, array $positions): array
    {
        $cuts = [0];

        for ($index = 1; $index < count($positions); $index++) {
            if (abs($positions[$index] - $positions[$index - 1]) !== 1) {
                $cuts[] = $index;
            }
        }

        $cuts[] = count($positions);

        $parts = [];

        for ($part = 0; $part + 1 < count($cuts); $part++) {
            $length = $cuts[$part + 1] - $cuts[$part];

            $parts[] = [
                'frame'      => $frame,
                'characters' => array_slice($characters, $cuts[$part], $length),
                'levels'     => array_slice($levels, $cuts[$part], $length),
                'place'      => array_sum(array_slice($positions, $cuts[$part], $length)) / $length,
            ];
        }

        if (count($parts) > 1 && $frame instanceof Text) {
            $this->cut($frame, $line, $parts);
        }

        return $parts;
    }

    /**
     * Splits a text frame into one frame per part, each as wide as its own text and placed
     * right after the one before it, the way dompdf splits text at the end of a line.
     *
     * @param  array<int, array{frame: AbstractFrameDecorator, characters: array<int, string>, levels: array<int, int>, place: float}>  $parts
     */
    protected function cut(Text $frame, LineBox $line, array &$parts): void
    {
        $x = (float) $frame->get_position('x');
        $y = (float) $frame->get_position('y');
        $spacing = $frame->get_text_spacing();
        $current = $frame;

        for ($index = 1; $index < count($parts); $index++) {
            $next = $current->split_text(count($parts[$index - 1]['characters']), false);

            if (! $next instanceof Text) {
                $rest = array_slice($parts, $index - 1);

                $parts = [...array_slice($parts, 0, $index - 1), array_merge($parts[$index - 1], [
                    'characters' => array_merge(...array_column($rest, 'characters')),
                    'levels'     => array_merge(...array_column($rest, 'levels')),
                    'place'      => array_sum(array_column($rest, 'place')) / count($rest),
                ])];

                break;
            }

            $next->set_text_spacing($spacing);
            $next->set_containing_line($line);

            $parts[$index]['frame'] = $current = $next;
        }

        foreach ($parts as $part) {
            $part['frame']->recalculate_width();
            $part['frame']->set_position($x, $y);

            $x += (float) $part['frame']->get_margin_width();
        }
    }

    /**
     * Moves the pieces of a line so they follow each other from left to right in the order of
     * their places, keeping the width each one had.
     *
     * @param  array<int, AbstractFrameDecorator>  $frames  in reading order
     * @param  array<int, float>  $places  where each piece belongs, left to right
     */
    protected function placePieces(array $frames, array $places): void
    {
        $count = count($frames);

        $starts = array_map(fn (AbstractFrameDecorator $frame): float => (float) $frame->get_position('x'), $frames);

        $advances = [];

        foreach ($frames as $index => $frame) {
            $advances[$index] = $index + 1 < $count
                ? $starts[$index + 1] - $starts[$index]
                : (float) $frame->get_margin_width();
        }

        asort($places);

        $cursor = min($starts);

        foreach (array_keys($places) as $index) {
            $frames[$index]->move($cursor - $starts[$index], 0);

            $cursor += $advances[$index];
        }
    }

    protected function isRightToLeft(AbstractFrameDecorator $frame): bool
    {
        return $frame->get_style()->direction === 'rtl';
    }
}

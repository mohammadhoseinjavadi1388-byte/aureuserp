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
     * The pieces of one line trade places so the first one ends up on the right. Latin
     * pieces that follow each other keep their own order, as in «Dell <b>XPS</b> 15».
     */
    protected function mirrorLine(LineBox $line): void
    {
        $frames = array_values(array_filter(
            $line->get_frames(),
            fn (AbstractFrameDecorator $frame): bool => $frame->get_positioner() instanceof InlinePositioner,
        ));

        $count = count($frames);

        if ($count < 2) {
            return;
        }

        $starts = array_map(fn (AbstractFrameDecorator $frame): float => (float) $frame->get_position('x'), $frames);

        $advances = [];

        foreach ($frames as $index => $frame) {
            $advances[$index] = $index + 1 < $count
                ? $starts[$index + 1] - $starts[$index]
                : (float) $frame->get_margin_width();
        }

        $classes = array_map(
            fn (AbstractFrameDecorator $frame): string => $frame instanceof Text ? BidiText::strongClass($frame->get_text()) : 'ON',
            $frames,
        );

        $cursor = min($starts);

        foreach (BidiText::visualOrder(BidiText::levels($classes, true)) as $index) {
            $frames[$index]->move($cursor - $starts[$index], 0);

            $cursor += $advances[$index];
        }
    }

    protected function isRightToLeft(AbstractFrameDecorator $frame): bool
    {
        return $frame->get_style()->direction === 'rtl';
    }
}

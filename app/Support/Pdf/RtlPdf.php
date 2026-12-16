<?php

namespace App\Support\Pdf;

use App\Support\JalaliDate;
use Barryvdh\DomPDF\PDF;
use Illuminate\Support\Facades\File;

/**
 * The PDF wrapper behind the `Pdf` facade (bound as `dompdf.wrapper` in AppServiceProvider).
 * Every PDF of the ERP, whether it starts from Pdf::loadView() or Pdf::loadHTML(), ends in
 * loadHTML(), so this is the one place where a right-to-left document is prepared. In a
 * left-to-right language the HTML is handed on untouched, unless it holds Persian or Arabic
 * text (a customer or product name): then only those letters are joined and their words put
 * in reading order, and the rest of the document stays as it was.
 */
class RtlPdf extends PDF
{
    /**
     * A copy of DejaVu Sans whose digit characters 0 to 9 are drawn with the font's own
     * Persian digit glyphs (U+06F0 to U+06F9), so a Persian PDF shows Persian digits while its
     * text, and anything copied out of it, keeps the Latin digits of the data. The files are
     * resources/fonts/pdf/DejaVuSansFaNum(-Bold).ttf with their dompdf metrics (.ufm), made
     * from dompdf's bundled DejaVu Sans with fontTools; only the digit entries of the
     * character map and the font names differ. DejaVu fonts are free to modify and share
     * under the Bitstream Vera licence kept in the files' name table, provided the modified
     * font is not called "Bitstream" or "Vera".
     */
    public const PERSIAN_DIGIT_FONT = 'DejaVu Sans FaNum';

    protected bool $hasRtlLayout = false;

    public function loadHTML(string $string, ?string $encoding = null): static
    {
        if (RtlHtml::isNeeded()) {
            $string = RtlHtml::prepare($string);

            if (JalaliDate::isActive()) {
                $this->registerPersianDigitFont();

                $this->dompdf->getOptions()->setIsFontSubsettingEnabled(true);
            }

            $this->attachLayout();
        } elseif (ArabicJoiner::hasLetters($string)) {
            $string = RtlHtml::joinLetters($string);

            $this->attachLayout();
        }

        parent::loadHTML($string, $encoding);

        return $this;
    }

    protected function attachLayout(): void
    {
        if ($this->hasRtlLayout) {
            return;
        }

        RtlLayout::attach($this->dompdf);

        $this->hasRtlLayout = true;
    }

    /**
     * Tells dompdf where the Persian-digit font is. dompdf keeps its list of added fonts in
     * its font directory, so the list is written only when the entry is missing or points to
     * other files.
     */
    protected function registerPersianDigitFont(): void
    {
        $directory = resource_path('fonts/pdf');

        $entry = [
            'normal'      => $directory.'/DejaVuSansFaNum',
            'bold'        => $directory.'/DejaVuSansFaNum-Bold',
            'italic'      => $directory.'/DejaVuSansFaNum',
            'bold_italic' => $directory.'/DejaVuSansFaNum-Bold',
        ];

        $metrics = $this->dompdf->getFontMetrics();
        $family = mb_strtolower(self::PERSIAN_DIGIT_FONT);

        if (($metrics->getFontFamilies()[$family] ?? null) === $entry) {
            return;
        }

        File::ensureDirectoryExists($this->dompdf->getOptions()->getFontDir());

        $metrics->setFontFamily($family, $entry);
    }
}

<?php

namespace App\Support\Pdf;

use Barryvdh\DomPDF\PDF;

/**
 * The PDF wrapper behind the `Pdf` facade (bound as `dompdf.wrapper` in AppServiceProvider).
 * Every PDF of the ERP, whether it starts from Pdf::loadView() or Pdf::loadHTML(), ends in
 * loadHTML(), so this is the one place where a right-to-left document is prepared. In a
 * left-to-right language the HTML is handed on untouched.
 */
class RtlPdf extends PDF
{
    protected bool $hasRtlLayout = false;

    public function loadHTML(string $string, ?string $encoding = null): static
    {
        if (RtlHtml::isNeeded()) {
            $string = RtlHtml::prepare($string);

            if (! $this->hasRtlLayout) {
                RtlLayout::attach($this->dompdf);

                $this->hasRtlLayout = true;
            }
        }

        parent::loadHTML($string, $encoding);

        return $this;
    }
}

<?php

namespace App\Filament\Forms\Components;

use Illuminate\Contracts\Support\Htmlable;
use Malzariey\FilamentDaterangepickerFilter\Fields\DateRangePicker;

/**
 * The package's date range picker with names a screen reader can say in the user's
 * language. The package view names its pop-up after the field's state path
 * («form.date_range») and writes «Previous month» / «Next month» into its buttons; the
 * rendered markup is reused as it is and only those names are replaced. If the package
 * ever renders other markup, the replacements find nothing and the picker keeps working.
 */
class AccessibleDateRangePicker extends DateRangePicker
{
    public function toHtml(): string
    {
        return strtr(parent::toHtml(), $this->accessibleNames());
    }

    /**
     * The package's own names mapped to translated ones.
     *
     * @return array<string, string>
     */
    protected function accessibleNames(): array
    {
        $label = $this->getLabel();

        $label = $label instanceof Htmlable ? strip_tags($label->toHtml()) : (string) $label;

        $names = [
            'Previous month'  => __('support::dashboard-date-range.navigation.previous-month'),
            'Next month'      => __('support::dashboard-date-range.navigation.next-month'),
            'Previous year'   => __('support::dashboard-date-range.navigation.previous-year'),
            'Next year'       => __('support::dashboard-date-range.navigation.next-year'),
            'Year'            => __('support::dashboard-date-range.navigation.year'),
            'Previous decade' => __('support::dashboard-date-range.navigation.previous-decade'),
            'Next decade'     => __('support::dashboard-date-range.navigation.next-decade'),
        ];

        $replacements = [
            ':aria-label="config.name"' => 'aria-label="'.e(filled($label) ? $label : __('support::dashboard-date-range.calendar')).'"',
        ];

        foreach ($names as $english => $translated) {
            $replacements['aria-label="'.$english.'"'] = 'aria-label="'.e($translated).'"';
        }

        return $replacements;
    }
}

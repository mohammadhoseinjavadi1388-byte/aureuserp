<?php

namespace Webkul\Support\Models\Concerns;

use Collator;
use Illuminate\Support\Str;
use Normalizer;

/**
 * For a model whose stored name is English but is shown in the viewer's language, such as a country or
 * a currency: lets a query on a column that points at it search and sort by the name the viewer reads.
 */
trait HasTranslatedNames
{
    /**
     * Records for a select field, keyed by id and labelled in the viewer's language, in that language's
     * alphabetical order; with a search, only the records it finds, the closest first.
     *
     * @return array<int, string>
     */
    abstract public static function selectOptions(?string $search = null): array;

    /**
     * The name of this record in the viewer's language.
     */
    abstract public function translatedName(): ?string;

    /**
     * Ids of the records a search finds, as selectOptions() finds them, for narrowing a query on a column
     * that points at them by what the viewer reads. An empty search finds none.
     *
     * @return array<int, int>
     */
    public static function idsMatching(?string $search): array
    {
        if (static::searchKey($search) === '') {
            return [];
        }

        return array_keys(static::selectOptions($search));
    }

    /**
     * Ids of every record, in the alphabetical order of its name in the viewer's language, for sorting a
     * query on a column that points at them the way the viewer reads it.
     *
     * @return array<int, int>
     */
    public static function idsInNameOrder(): array
    {
        return array_keys(static::selectOptions());
    }

    /**
     * A form of the text to compare searches on: lower case, without diacritics, the half-space or the
     * kashida, and with the Arabic forms of ی and ک replaced by the Persian ones.
     */
    protected static function searchKey(?string $value): string
    {
        $value = (string) $value;

        if ($value === '') {
            return '';
        }

        if (class_exists(Normalizer::class)) {
            $value = (string) Normalizer::normalize($value, Normalizer::FORM_D);
        }

        $value = (string) preg_replace('/[\p{Mn}\x{200C}\x{200D}\x{0640}]/u', '', $value);

        $value = strtr($value, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ة' => 'ه']);

        return Str::squish(Str::lower($value));
    }

    /**
     * @param  array<int, string>  $labels
     * @return array<int, string>
     */
    protected static function sortedByLabel(array $labels): array
    {
        $collator = class_exists(Collator::class) ? Collator::create(app()->getLocale()) : null;

        if ($collator instanceof Collator) {
            $collator->asort($labels);

            return $labels;
        }

        asort($labels, SORT_NATURAL | SORT_FLAG_CASE);

        return $labels;
    }
}

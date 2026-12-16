<?php

namespace Webkul\Support;

use Filament\Facades\Filament;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Filament\GlobalSearch\Providers\DefaultGlobalSearchProvider;
use Filament\Navigation\NavigationGroup;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use UnitEnum;

class GlobalSearchProvider extends DefaultGlobalSearchProvider
{
    /**
     * Joins the parts of a group heading: the module first, then the resource. The middle dot reads the same way
     * in left-to-right and right-to-left text. The quick navigation palette splits the heading on it again.
     */
    public const HEADING_SEPARATOR = ' · ';

    public function getResults(string $query): ?GlobalSearchResults
    {
        $builder = GlobalSearchResults::make();

        $resources = Filament::getResources();

        usort(
            $resources,
            fn (string $a, string $b): int => ($a::getGlobalSearchSort() ?? 0) <=> ($b::getGlobalSearchSort() ?? 0),
        );

        $groups = [];

        $shownUrls = [];

        foreach ($resources as $resource) {
            if (! $resource::canGloballySearch()) {
                continue;
            }

            $resourceResults = $this->withoutShownUrls($resource::getGlobalSearchResults($query), $shownUrls);

            if (! $resourceResults->count()) {
                continue;
            }

            $module = $this->moduleLabel($resource);

            $label = $resource::getPluralModelLabel();

            $groups[] = [
                'results' => $resourceResults,
                'heading' => $this->heading([$module, $label]),
                'long'    => $this->heading([$module, $this->clusterLabel($resource), $label]),
            ];
        }

        $headingCounts = array_count_values(array_column($groups, 'heading'));

        foreach ($groups as $group) {
            $heading = $headingCounts[$group['heading']] > 1 ? $group['long'] : $group['heading'];

            $existing = $builder->getCategories()->get($heading);

            $builder->category(
                $heading,
                $existing === null ? $group['results'] : Collection::make($existing)->merge($group['results']),
            );
        }

        return $builder;
    }

    /**
     * The translated name of the sidebar group the resource lives in, such as «حسابداری» or «فروش».
     *
     * @param  class-string  $resource
     */
    protected function moduleLabel(string $resource): ?string
    {
        $cluster = $resource::getCluster();

        $group = $cluster ? $cluster::getNavigationGroup() : $resource::getNavigationGroup();

        if ($group instanceof HasLabel) {
            return $this->plainText($group->getLabel());
        }

        if ($group instanceof UnitEnum) {
            $group = $group->name;
        }

        if (! is_string($group) || $group === '') {
            return null;
        }

        $navigationGroup = Filament::getCurrentOrDefaultPanel()?->getNavigationGroups()[$group] ?? null;

        if ($navigationGroup instanceof NavigationGroup) {
            return $this->plainText($navigationGroup->getLabel()) ?? $group;
        }

        return $group;
    }

    /**
     * The translated name of the resource's cluster, such as «مشتریان» or «تأمین‌کنندگان».
     *
     * @param  class-string  $resource
     */
    protected function clusterLabel(string $resource): ?string
    {
        $cluster = $resource::getCluster();

        if (! $cluster) {
            return null;
        }

        return $this->plainText($cluster::getClusterBreadcrumb() ?? $cluster::getNavigationLabel());
    }

    /**
     * The results whose page no earlier result opens. Two resources can serve the same records at the
     * same address, such as a module's company resource and the base resource it extends; the record is
     * then listed once.
     *
     * @param  Collection<int, GlobalSearchResult>  $results
     * @param  array<string, true>  $shownUrls
     * @return Collection<int, GlobalSearchResult>
     */
    protected function withoutShownUrls(Collection $results, array &$shownUrls): Collection
    {
        return $results
            ->reject(function (GlobalSearchResult $result) use (&$shownUrls): bool {
                if (isset($shownUrls[$result->url])) {
                    return true;
                }

                $shownUrls[$result->url] = true;

                return false;
            })
            ->values();
    }

    /**
     * Join the filled parts, leaving out a part that repeats an earlier one.
     *
     * @param  array<int, ?string>  $parts
     */
    protected function heading(array $parts): string
    {
        $heading = [];

        foreach ($parts as $part) {
            if (blank($part) || in_array($part, $heading, true)) {
                continue;
            }

            $heading[] = $part;
        }

        return implode(self::HEADING_SEPARATOR, $heading);
    }

    protected function plainText(string|Htmlable|null $label): ?string
    {
        if ($label instanceof Htmlable) {
            return trim(strip_tags($label->toHtml()));
        }

        return $label;
    }
}

<?php

namespace Webkul\Accounting\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Webkul\Accounting\Support\OpenDocuments;

/**
 * Makes the «overdue» list view include partly paid documents that still have money due,
 * the same documents the accounting overview counts as late.
 */
trait ListsPartlyPaidOverdueDocuments
{
    public function getPresetTableViews(): array
    {
        $presets = parent::getPresetTableViews();

        if (isset($presets['overdue'])) {
            $presets['overdue']->modifyQueryUsing(fn (Builder $query): Builder => OpenDocuments::overdue($query));
        }

        return $presets;
    }
}

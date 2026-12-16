<?php

namespace Webkul\Sale\Filament\Clusters\Orders\Resources\Concerns;

use Webkul\Account\Filament\Resources\InvoiceResource\Actions\PreviewAction;
use Webkul\Chatter\Filament\Actions\ChatterAction;

trait ShowsReadOnlyInvoiceActions
{
    /**
     * A user who may only read the invoice keeps the chatter and the preview. Paying,
     * confirming, cancelling, checking, reversing, resetting, sending and deleting all
     * change the invoice, so they need the update permission.
     */
    protected function getHeaderActions(): array
    {
        $actions = parent::getHeaderActions();

        if (static::getResource()::canEdit($this->getRecord())) {
            return $actions;
        }

        return array_values(array_filter(
            $actions,
            fn (mixed $action): bool => $action instanceof ChatterAction || $action instanceof PreviewAction,
        ));
    }
}

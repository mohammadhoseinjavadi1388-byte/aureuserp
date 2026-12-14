<?php

namespace Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

trait AuthorizesOrderUpdate
{
    /**
     * Lets only users who may update the quotation or order run this action. The resource
     * of the page that shows the record decides, so the CRM quotation pages use the CRM
     * quotation policy and the sales pages use the sales quotation or order policy.
     */
    protected function authorizeOrderUpdate(): static
    {
        return $this->authorize(function (?Model $record, mixed $livewire): bool {
            if (! $record) {
                return false;
            }

            if (is_object($livewire) && method_exists($livewire, 'getResource')) {
                return $livewire::getResource()::canEdit($record);
            }

            return Gate::allows('update', $record);
        });
    }
}

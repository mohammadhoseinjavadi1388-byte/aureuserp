<?php

namespace Webkul\Account\Filament\Resources\InvoiceResource\Actions\Concerns;

use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;

trait AuthorizesByUpdatePermission
{
    /**
     * Paying, confirming, cancelling, checking, reversing, resetting and sending all change
     * the move, so they follow the update permission of the resource the page belongs to.
     * A user who may only read the move keeps the chatter and the preview. Outside a
     * resource page the action keeps its own visibility rules.
     */
    protected function authorizeByUpdatePermission(): static
    {
        return $this->authorize(function (?Model $record, Component $livewire): bool {
            if (! $record || ! $livewire instanceof Page) {
                return true;
            }

            return $livewire::getResource()::canEdit($record);
        });
    }
}

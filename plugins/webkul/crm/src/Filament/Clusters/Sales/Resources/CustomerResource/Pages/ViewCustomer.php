<?php

namespace Webkul\Crm\Filament\Clusters\Sales\Resources\CustomerResource\Pages;

use Filament\Actions\EditAction;
use Illuminate\Contracts\Support\Htmlable;
use Webkul\Contact\Filament\Resources\PartnerResource\Pages\ViewPartner as BaseViewPartner;
use Webkul\Crm\Filament\Clusters\Sales\Resources\CustomerResource;

class ViewCustomer extends BaseViewPartner
{
    protected static string $resource = CustomerResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('crm::filament/clusters/sales/resources/customer.pages.view.title');
    }

    protected function getHeaderActions(): array
    {
        return array_values(array_filter(
            parent::getHeaderActions(),
            fn ($action): bool => ! $action instanceof EditAction,
        ));
    }
}

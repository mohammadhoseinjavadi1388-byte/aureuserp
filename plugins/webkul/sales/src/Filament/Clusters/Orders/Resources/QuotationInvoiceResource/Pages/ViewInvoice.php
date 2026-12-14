<?php

namespace Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource\Pages;

use Webkul\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource\Pages\ViewInvoice as BaseViewInvoice;
use Webkul\Sale\Filament\Clusters\Orders\Resources\Concerns\ShowsReadOnlyInvoiceActions;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource;

class ViewInvoice extends BaseViewInvoice
{
    use ShowsReadOnlyInvoiceActions;

    protected static string $resource = QuotationInvoiceResource::class;
}

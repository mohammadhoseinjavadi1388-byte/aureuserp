<?php

namespace Webkul\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource\Pages;

use Webkul\Account\Filament\Resources\InvoiceResource\Pages\ListInvoices as BaseListInvoices;
use Webkul\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource;
use Webkul\Accounting\Filament\Concerns\ListsPartlyPaidOverdueDocuments;

class ListInvoices extends BaseListInvoices
{
    use ListsPartlyPaidOverdueDocuments;

    protected static string $resource = InvoiceResource::class;
}

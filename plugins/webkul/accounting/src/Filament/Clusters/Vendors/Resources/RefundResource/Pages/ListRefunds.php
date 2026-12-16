<?php

namespace Webkul\Accounting\Filament\Clusters\Vendors\Resources\RefundResource\Pages;

use Webkul\Account\Filament\Resources\InvoiceResource\Pages\ListInvoices as BaseListInvoices;
use Webkul\Accounting\Filament\Clusters\Vendors\Resources\RefundResource;
use Webkul\Accounting\Filament\Concerns\ListsPartlyPaidOverdueDocuments;

class ListRefunds extends BaseListInvoices
{
    use ListsPartlyPaidOverdueDocuments;

    protected static string $resource = RefundResource::class;
}

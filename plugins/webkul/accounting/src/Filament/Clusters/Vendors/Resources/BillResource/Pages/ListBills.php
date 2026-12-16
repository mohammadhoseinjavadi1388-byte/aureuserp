<?php

namespace Webkul\Accounting\Filament\Clusters\Vendors\Resources\BillResource\Pages;

use Webkul\Account\Filament\Resources\BillResource\Pages\ListBills as BaseListBills;
use Webkul\Accounting\Filament\Clusters\Vendors\Resources\BillResource;
use Webkul\Accounting\Filament\Concerns\ListsPartlyPaidOverdueDocuments;

class ListBills extends BaseListBills
{
    use ListsPartlyPaidOverdueDocuments;

    protected static string $resource = BillResource::class;
}

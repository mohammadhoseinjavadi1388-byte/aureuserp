<?php

namespace Webkul\Accounting\Filament\Clusters\Configuration\Resources\BankAccountResource\Pages;

use Webkul\Account\Filament\Resources\BankAccountResource\Pages\ListBankAccounts as BaseListBankAccounts;
use Webkul\Accounting\Filament\Clusters\Configuration\Resources\BankAccountResource;

class ListBankAccounts extends BaseListBankAccounts
{
    protected static string $resource = BankAccountResource::class;
}

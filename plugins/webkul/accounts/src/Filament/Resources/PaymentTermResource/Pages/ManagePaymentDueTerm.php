<?php

namespace Webkul\Account\Filament\Resources\PaymentTermResource\Pages;

use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\ManageRelatedRecords;
use Webkul\Account\Filament\Resources\PaymentTermResource;
use Webkul\Account\Traits\PaymentDueTerm;

class ManagePaymentDueTerm extends ManageRelatedRecords
{
    use PaymentDueTerm;

    protected static string $resource = PaymentTermResource::class;

    protected static string $relationship = 'dueTerms';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    /**
     * The translated name of the related records, shown in the page title and the breadcrumb.
     */
    public static function getRelationshipTitle(): string
    {
        return __('accounts::filament/resources/payment-term/pages/manage-payment-term.title');
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Top;
    }

    public static function getNavigationLabel(): string
    {
        return __('accounts::filament/resources/payment-term/pages/manage-payment-term.navigation.title');
    }
}

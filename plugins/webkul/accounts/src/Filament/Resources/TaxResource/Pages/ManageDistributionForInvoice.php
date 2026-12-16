<?php

namespace Webkul\Account\Filament\Resources\TaxResource\Pages;

use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\ManageRelatedRecords;
use Webkul\Account\Enums\DocumentType;
use Webkul\Account\Filament\Resources\TaxResource;
use Webkul\Account\Traits\TaxPartition;

class ManageDistributionForInvoice extends ManageRelatedRecords
{
    use TaxPartition;

    protected static string $resource = TaxResource::class;

    protected static string $relationship = 'invoiceRepartitionLines';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document';

    /**
     * The translated name of the related records, shown in the page title and the breadcrumb.
     */
    public static function getRelationshipTitle(): string
    {
        return __('accounts::filament/resources/tax/pages/manage-distribution-for-invoice.title');
    }

    public function getDocumentType(): string
    {
        return DocumentType::INVOICE->value;
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Top;
    }

    public static function getNavigationLabel(): string
    {
        return __('accounts::filament/resources/tax/pages/manage-distribution-for-invoice.navigation.title');
    }
}

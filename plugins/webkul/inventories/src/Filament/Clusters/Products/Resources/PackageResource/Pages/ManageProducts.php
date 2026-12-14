<?php

namespace Webkul\Inventory\Filament\Clusters\Products\Resources\PackageResource\Pages;

use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\QuantityResource;
use Webkul\Inventory\Filament\Clusters\Products\Resources\PackageResource;
use Webkul\Support\Traits\HasRecordNavigationTabs;

class ManageProducts extends ManageRelatedRecords
{
    use HasRecordNavigationTabs;

    protected static string $resource = PackageResource::class;

    protected static string $relationship = 'quantities';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    /**
     * The translated name of the related records, shown in the page title and the breadcrumb.
     */
    public static function getRelationshipTitle(): string
    {
        return __('inventories::filament/clusters/products/resources/package/pages/manage-products.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('inventories::filament/clusters/products/resources/package/pages/manage-products.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(QuantityResource::getModelLabel())
            ->pluralModelLabel(QuantityResource::getPluralModelLabel())
            ->columns([
                TextColumn::make('product.name')
                    ->label(__('inventories::filament/clusters/products/resources/package/pages/manage-products.table.columns.product')),
                TextColumn::make('lot.name')
                    ->label(__('inventories::filament/clusters/products/resources/package/pages/manage-products.table.columns.lot')),
                TextColumn::make('quantity')
                    ->label(__('inventories::filament/clusters/products/resources/package/pages/manage-products.table.columns.quantity')),
                TextColumn::make('product.uom.name')
                    ->label(__('inventories::filament/clusters/products/resources/package/pages/manage-products.table.columns.unit-of-measure')),
            ])
            ->paginated(false)
            ->modifyQueryUsing(fn ($query) => $query->where('location_id', $this->getOwnerRecord()->location_id));
    }
}

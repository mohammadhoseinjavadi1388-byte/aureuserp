<?php

namespace Webkul\Sale\Filament\Clusters\Orders\Resources;

use Closure;
use Filament\Resources\Pages\Page;
use Filament\Resources\ParentResourceRegistration;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\DeliveryResource as BaseDeliveryResource;
use Webkul\Inventory\Models\Delivery;
use Webkul\PluginManager\Package;
use Webkul\Sale\Filament\Clusters\Orders;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource\Pages\EditDelivery;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource\Pages\ManageMoves;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource\Pages\ViewDelivery;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource\Tables\QuotationDeliveriesTable;

class QuotationDeliveryResource extends BaseDeliveryResource
{
    protected static ?string $model = Delivery::class;

    protected static ?string $parentResource = QuotationResource::class;

    protected static ?string $slug = 'deliveries';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $cluster = Orders::class;

    /**
     * Deliveries are searched in the Inventory module itself. Searching them here as well
     * would list every delivery twice, and would query missing tables when Inventory is
     * not installed.
     */
    protected static bool $isGloballySearchable = false;

    public static function canAccess(): bool
    {
        $parentResource = static::$parentResource;

        return static::isInventoryInstalled() && $parentResource::canAccess();
    }

    /**
     * The delivery pages stay registered when Inventory is not installed, so a typed URL
     * must end in "not found" before any query touches the missing inventory tables.
     */
    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        if (! static::isInventoryInstalled()) {
            return null;
        }

        return parent::resolveRecordRouteBinding($key, $modifyQuery);
    }

    public static function isInventoryInstalled(): bool
    {
        return Package::isPluginInstalled('inventories');
    }

    public static function getParentResourceRegistration(): ?ParentResourceRegistration
    {
        return QuotationResource::asParent()
            ->relationship('operations')
            ->inverseRelationship('saleOrder');
    }

    public static function table(Table $table): Table
    {
        return QuotationDeliveriesTable::configure($table, static::class);
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewDelivery::class,
            EditDelivery::class,
            ManageMoves::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'view'  => ViewDelivery::route('/{record}/view'),
            'edit'  => EditDelivery::route('/{record}/edit'),
            'moves' => ManageMoves::route('/{record}/moves'),
        ];
    }
}

<?php

namespace Webkul\Invoice\Filament\Clusters\Settings\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Schema;
use Webkul\PluginManager\Package;
use Webkul\Product\Settings\ProductSettings;
use Webkul\Support\Enums\NavigationGroup;
use Webkul\Support\Filament\Clusters\Settings;
use Webkul\Support\Filament\Concerns\HasTranslatedNavigationGroup;

class Products extends SettingsPage
{
    use HasPageShield, HasTranslatedNavigationGroup;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Invoice;

    protected static ?int $navigationSort = 1;

    protected static string $settings = ProductSettings::class;

    protected static ?string $cluster = Settings::class;

    protected static function getPagePermission(): ?string
    {
        return 'page_invoice_products';
    }

    public function getBreadcrumbs(): array
    {
        return [
            __('Manage Products'),
        ];
    }

    public function getTitle(): string
    {
        return __('Manage Products');
    }

    public static function getNavigationLabel(): string
    {
        return __('Manage Products');
    }

    /**
     * Accounting has its own product settings page that edits the same settings, so with
     * Accounting installed this page leaves the navigation to it and the setting is listed
     * once.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return ! Package::isPluginInstalled('accounting')
            && static::canAccess()
            && parent::shouldRegisterNavigation();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('enable_uom')
                    ->label(__('Unit of Measure'))
                    ->helperText(__('Sell and purchase products in different units of measure')),
            ]);
    }
}

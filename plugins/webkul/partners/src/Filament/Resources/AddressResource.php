<?php

namespace Webkul\Partner\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Partner\Filament\Resources\AddressResource\Schemas\AddressForm;
use Webkul\Partner\Filament\Resources\AddressResource\Tables\AddressesTable;
use Webkul\Partner\Models\Address;
use Webkul\Partner\Models\Partner;

class AddressResource extends Resource
{
    protected static ?string $model = Address::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return __('partners::filament/resources/address.model-label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('partners::filament/resources/address.plural-model-label');
    }

    /**
     * Only addresses whose contact the current user reaches through the partner ownership scope, the
     * same one the contacts list applies. A user with global record access sees every address, as
     * before, including addresses without a contact.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (blank(Partner::query()->ownership()->getQuery()->wheres)) {
            return $query;
        }

        return $query->whereHas('parent', fn (Builder $parent): Builder => $parent->withTrashed()->ownership());
    }

    public static function form(Schema $schema): Schema
    {
        return AddressForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AddressesTable::configure($table);
    }
}

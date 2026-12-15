<?php

namespace Webkul\Partner\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Webkul\Partner\Filament\Resources\BankAccountResource\Schemas\BankAccountForm;
use Webkul\Partner\Filament\Resources\BankAccountResource\Tables\BankAccountsTable;
use Webkul\Partner\Models\BankAccount;
use Webkul\Partner\Models\Partner;

class BankAccountResource extends Resource
{
    protected static ?string $model = BankAccount::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    public static function getModelLabel(): string
    {
        return __('partners::filament/resources/bank-account.model-label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('partners::filament/resources/bank-account.plural-model-label');
    }

    public static function getNavigationGroup(): string
    {
        return __('partners::filament/resources/bank-account.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('partners::filament/resources/bank-account.navigation.title');
    }

    /**
     * Only accounts whose holder the current user reaches through the partner ownership scope, the
     * same one the contacts list applies: a user with individual or team record access sees, opens
     * and edits only the bank accounts of their own contacts. Global users see every account.
     */
    public static function getEloquentQuery(): Builder
    {
        return static::scopeToReachableHolders(parent::getEloquentQuery());
    }

    /**
     * Limits a bank account query to the accounts whose holder the current user reaches through the
     * partner ownership scope, archived holders included. A user whose partner scope is global gets
     * the query back unchanged, so filters and lists built on it keep every account for them.
     */
    public static function scopeToReachableHolders(Builder $query): Builder
    {
        if (blank(Partner::query()->ownership()->getQuery()->wheres)) {
            return $query;
        }

        return $query->whereHas('partner', fn (Builder $holder): Builder => $holder->withTrashed()->ownership());
    }

    public static function form(Schema $schema): Schema
    {
        return BankAccountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BankAccountsTable::configure($table);
    }
}

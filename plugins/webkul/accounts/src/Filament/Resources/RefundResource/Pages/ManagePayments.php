<?php

namespace Webkul\Account\Filament\Resources\RefundResource\Pages;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Tables\Table;
use Webkul\Account\Filament\Resources\PaymentResource;
use Webkul\Account\Filament\Resources\RefundResource;

class ManagePayments extends ManageRelatedRecords
{
    protected static string $resource = RefundResource::class;

    protected static string $relationship = 'matchedPayments';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-currency-dollar';

    /**
     * The translated name of the related records, shown in the page title and the breadcrumb.
     */
    public static function getRelationshipTitle(): string
    {
        return __('accounts::filament/resources/refund/pages/manage-payments.navigation.title');
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Top;
    }

    public static function getNavigationLabel(): string
    {
        return __('accounts::filament/resources/refund/pages/manage-payments.navigation.title');
    }

    public function table(Table $table): Table
    {
        return PaymentResource::table($table)
            ->modelLabel(PaymentResource::getModelLabel())
            ->pluralModelLabel(PaymentResource::getPluralModelLabel())
            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => PaymentResource::getUrl('view', ['record' => $record]))
                    ->openUrlInNewTab(false),

                EditAction::make()
                    ->url(fn ($record) => PaymentResource::getUrl('edit', ['record' => $record]))
                    ->openUrlInNewTab(false),
            ]);
    }
}

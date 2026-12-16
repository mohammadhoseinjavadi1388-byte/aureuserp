<?php

namespace Webkul\Partner\Filament\Resources\AddressResource\Schemas;

use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Webkul\Partner\Enums\AddressType;
use Webkul\Partner\Filament\Resources\PartnerResource;
use Webkul\Partner\Filament\Resources\PartnerResource\Pages\ManageAddresses;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Support\Models\Country;

class AddressForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Radio::make('sub_type')
                ->label(__('partners::filament/resources/address.form.type'))
                ->hiddenLabel()
                ->options(AddressType::class)
                ->default(AddressType::INVOICE->value)
                ->inline()
                ->columnSpan(2),
            Select::make('parent_id')
                ->label(__('partners::filament/resources/address.form.partner'))
                ->relationship(
                    'parent',
                    'name',
                    modifyQueryUsing: fn (Builder $query, ?Model $record, mixed $livewire): Builder => $query
                        ->where(ReachableRecord::ownedOrSelected(fn (): array => static::allowedParentIds($record, $livewire))),
                )
                ->rule(fn (?Model $record, mixed $livewire): ReachableRecord => new ReachableRecord(Partner::class, static::allowedParentIds($record, $livewire)))
                ->validationMessages(ReachableRecord::selectMessages())
                ->searchable()
                ->preload()
                ->required()
                ->columnSpan(2)
                ->hiddenOn([ManageAddresses::class])
                ->createOptionForm(fn (Schema $schema): Schema => PartnerResource::form($schema)),
            TextInput::make('name')
                ->label(__('partners::filament/resources/address.form.name'))
                ->required()
                ->maxLength(255),
            TextInput::make('email')
                ->label(__('partners::filament/resources/address.form.email'))
                ->email()
                ->maxLength(255),
            TextInput::make('phone')
                ->label(__('partners::filament/resources/address.form.phone'))
                ->tel()
                ->maxLength(255),
            TextInput::make('mobile')
                ->label(__('partners::filament/resources/address.form.mobile'))
                ->tel(),
            TextInput::make('street1')
                ->label(__('partners::filament/resources/address.form.street1'))
                ->maxLength(255),
            TextInput::make('street2')
                ->label(__('partners::filament/resources/address.form.street2'))
                ->maxLength(255),
            TextInput::make('city')
                ->label(__('partners::filament/resources/address.form.city'))
                ->maxLength(255),
            TextInput::make('zip')
                ->label(__('partners::filament/resources/address.form.zip'))
                ->maxLength(255),
            Select::make('country_id')
                ->label(__('partners::filament/resources/address.form.country'))
                ->relationship(name: 'country', titleAttribute: 'name')
                ->options(fn (): array => Country::selectOptions())
                ->getSearchResultsUsing(fn (?string $search): array => Country::selectOptions($search))
                ->afterStateUpdated(fn (Set $set) => $set('state_id', null))
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(function (Set $set, Get $get) {
                    $set('state_id', null);
                }),
            Select::make('state_id')
                ->label(__('partners::filament/resources/address.form.state'))
                ->relationship(
                    name: 'state',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn (Get $get, Builder $query) => $query->where('country_id', $get('country_id')),
                )
                ->createOptionForm(function (Schema $schema, Get $get, Set $set) {
                    return $schema
                        ->components([
                            TextInput::make('name')
                                ->label(__('partners::filament/resources/address.form.name'))
                                ->required(),
                            TextInput::make('code')
                                ->label(__('partners::filament/resources/address.form.code'))
                                ->required()
                                ->unique('states'),
                            Select::make('country_id')
                                ->label(__('partners::filament/resources/address.form.country'))
                                ->relationship('country', 'name')
                                ->options(fn (): array => Country::selectOptions())
                                ->getSearchResultsUsing(fn (?string $search): array => Country::selectOptions($search))
                                ->searchable()
                                ->preload()
                                ->live()
                                ->default($get('country_id'))
                                ->afterStateUpdated(function (Get $get) use ($set) {
                                    $set('country_id', $get('country_id'));
                                }),
                        ]);
                })
                ->searchable()
                ->preload(),
        ])
            ->columns(2);
    }

    /**
     * The partners the address may belong to besides those the current user reaches, both read on
     * the server: the partner stored on the address being edited, and the partner whose addresses
     * list the form opens from.
     *
     * @return array<int, mixed>
     */
    protected static function allowedParentIds(?Model $record, mixed $livewire): array
    {
        $ids = [$record?->getAttribute('parent_id')];

        if (is_object($livewire) && method_exists($livewire, 'getOwnerRecord')) {
            $ownerRecord = $livewire->getOwnerRecord();

            if ($ownerRecord instanceof Partner) {
                $ids[] = $ownerRecord->getKey();
            }
        }

        return $ids;
    }
}

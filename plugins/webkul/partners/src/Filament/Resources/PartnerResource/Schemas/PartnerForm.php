<?php

namespace Webkul\Partner\Filament\Resources\PartnerResource\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Filament\Resources\PartnerResource;
use Webkul\Partner\Filament\Resources\PartnerResource\Support\PartnerSchemaRegistry as Registry;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Support\Models\Country;

class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(array_merge(
                [static::generalSection()],
                Registry::renderForm('general.after'),
                [static::tabs()],
            ))
            ->columns(2);
    }

    public static function generalSection(): Section
    {
        return Section::make(__('partners::filament/resources/partner.form.sections.general.title'))
            ->schema([
                Group::make()
                    ->schema([
                        Group::make()
                            ->schema([
                                Radio::make('account_type')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.account-type'))
                                    ->hiddenLabel()
                                    ->inline()
                                    ->columnSpan(2)
                                    ->options(AccountType::class)
                                    ->default(AccountType::INDIVIDUAL->value)
                                    ->options(function () {
                                        $options = AccountType::options();

                                        unset($options[AccountType::ADDRESS->value]);

                                        return $options;
                                    })
                                    ->live(),
                                TextInput::make('name')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.name'))
                                    ->hiddenLabel()
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpan(2)
                                    ->placeholder(fn (Get $get): string => $get('account_type') === AccountType::INDIVIDUAL ? __('partners::filament/resources/partner.form.sections.general.fields.name-placeholder-individual') : __('partners::filament/resources/partner.form.sections.general.fields.name-placeholder-company'))
                                    ->live(onBlur: true)
                                    ->hint(fn (?string $state, ?Model $record): ?string => static::findNamesake($state, $record)
                                        ? __('partners::filament/resources/partner.form.sections.general.fields.name-duplicate-hint')
                                        : null)
                                    ->hintIcon(fn (?string $state, ?Model $record): ?string => static::findNamesake($state, $record) ? 'heroicon-o-exclamation-triangle' : null)
                                    ->hintColor('warning')
                                    ->hintAction(
                                        Action::make('openNamesake')
                                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.name-duplicate-open'))
                                            ->link()
                                            ->url(fn (Get $get, ?Model $record, $livewire): ?string => static::namesakeUrl($livewire, static::findNamesake($get('name'), $record)))
                                            ->openUrlInNewTab()
                                            ->visible(fn (Get $get, ?Model $record, $livewire): bool => filled(static::namesakeUrl($livewire, static::findNamesake($get('name'), $record))))
                                    )
                                    ->extraInputAttributes(['style' => 'font-size: 1.25rem;height: 2.5rem;']),
                                Select::make('parent_id')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.company'))
                                    ->relationship(
                                        name: 'parent',
                                        titleAttribute: 'name',
                                        modifyQueryUsing: fn (Builder $query, ?Model $record): Builder => $query
                                            ->where(function ($q) {
                                                $q->where('account_type', 'company')
                                                    ->orWhere('sub_type', 'company');
                                            })
                                            ->where(ReachableRecord::ownedOrSelected($record?->getAttribute('parent_id')))
                                    )
                                    ->rule(fn (?Model $record): ReachableRecord => new ReachableRecord(Partner::class, [$record?->getAttribute('parent_id')]))
                                    ->validationMessages(ReachableRecord::selectMessages())
                                    ->visible(fn (Get $get): bool => $get('account_type') === AccountType::INDIVIDUAL)
                                    ->searchable()
                                    ->preload()
                                    ->columnSpan(2)
                                    ->createOptionForm(fn (Schema $schema): Schema => PartnerResource::form($schema))
                                    ->editOptionForm(fn (Schema $schema): Schema => PartnerResource::form($schema))
                                    ->editOptionAction(fn (Action $action): Action => $action->authorize(fn (Select $component): bool => ReachableRecord::reaches($component->getSelectedRecord())))
                                    ->createOptionAction(function (Action $action) {
                                        $action
                                            ->mountUsing(function (?Schema $schema): void {
                                                $schema?->fill();

                                                $schema?->fillPartially(['account_type' => AccountType::COMPANY->value], ['account_type']);
                                            })
                                            ->mutateDataUsing(function (array $data) {
                                                $data['account_type'] = AccountType::COMPANY->value;

                                                return $data;
                                            });
                                    })
                                    ->afterStateHydrated(function (Select $component, $state) {
                                        if (empty($state)) {
                                            $component->state(null);

                                            return;
                                        }

                                        $parent = Partner::find($state);

                                        if (! $parent) {
                                            $component->state(null);
                                        }
                                    }),
                            ]),
                        Group::make()
                            ->schema([
                                FileUpload::make('avatar')
                                    ->image()
                                    ->acceptedFileTypes([
                                        'image/jpeg',
                                        'image/png',
                                        'image/gif',
                                        'image/bmp',
                                        'image/webp',
                                    ])
                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.avatar'))
                                    ->hiddenLabel()
                                    ->automaticallyResizeImagesMode('cover')
                                    ->imageEditor()
                                    ->avatar()
                                    ->directory('partners/avatar')
                                    ->visibility('public'),
                            ]),
                    ])->columns(2),
                Group::make()
                    ->schema([
                        TextInput::make('tax_id')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.tax-id'))
                            ->placeholder(__('partners::filament/resources/partner.form.sections.general.fields.tax-id-placeholder'))
                            ->extraInputAttributes(['class' => 'bridge-latin'])
                            ->maxLength(255),
                        TextInput::make('job_title')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.job-title'))
                            ->placeholder(__('partners::filament/resources/partner.form.sections.general.fields.job-title-placeholder'))
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => in_array($get('account_type'), [AccountType::INDIVIDUAL, AccountType::INDIVIDUAL->value], true)),
                        TextInput::make('phone')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.phone'))
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('mobile')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.mobile'))
                            ->maxLength(255)
                            ->tel(),
                        TextInput::make('email')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.email'))
                            ->email()
                            ->maxLength(255),
                        TextInput::make('website')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.website'))
                            ->maxLength(255)
                            ->url(),
                        Select::make('title_id')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.title'))
                            ->relationship('title', 'name')
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.name'))
                                    ->required()
                                    ->maxLength(255)
                                    ->unique('partners_titles'),
                                TextInput::make('short_name')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.short-name'))
                                    ->required()
                                    ->maxLength(255)
                                    ->unique('partners_titles'),
                            ])
                            ->visible(fn (Get $get): bool => in_array($get('account_type'), [AccountType::INDIVIDUAL, AccountType::INDIVIDUAL->value], true)),
                        Select::make('tags')
                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.tags'))
                            ->relationship(name: 'tags', titleAttribute: 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Group::make()
                                    ->schema([
                                        TextInput::make('name')
                                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.name'))
                                            ->required()
                                            ->maxLength(255)
                                            ->unique('partners_tags'),
                                        ColorPicker::make('color')
                                            ->label(__('partners::filament/resources/partner.form.sections.general.fields.color'))
                                            ->hexColor(),
                                    ])
                                    ->columns(2),
                            ]),

                        Fieldset::make(__('partners::filament/resources/partner.form.sections.general.address.title'))
                            ->schema([
                                TextInput::make('street1')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.street1'))
                                    ->maxLength(255),
                                TextInput::make('street2')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.street2'))
                                    ->maxLength(255),
                                TextInput::make('city')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.city'))
                                    ->maxLength(255),
                                TextInput::make('zip')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.zip'))
                                    ->maxLength(255),
                                Select::make('country_id')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.country'))
                                    ->relationship(name: 'country', titleAttribute: 'name')
                                    ->options(fn (): array => Country::selectOptions())
                                    ->getSearchResultsUsing(fn (?string $search): array => Country::selectOptions($search))
                                    ->afterStateUpdated(fn (Set $set) => $set('state_id', null))
                                    ->searchable()
                                    ->preload()
                                    ->afterStateUpdated(function (Set $set, Get $get) {
                                        $set('state_id', null);
                                    })
                                    ->live(),
                                Select::make('state_id')
                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.state'))
                                    ->relationship(
                                        name: 'state',
                                        titleAttribute: 'name',
                                        modifyQueryUsing: fn (Get $get, Builder $query) => $query->where('country_id', $get('country_id')),
                                    )
                                    ->createOptionForm(function (Schema $schema, Get $get, Set $set) {
                                        return $schema
                                            ->components([
                                                TextInput::make('name')
                                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.name'))
                                                    ->required()
                                                    ->maxLength(255),
                                                TextInput::make('code')
                                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.code'))
                                                    ->required()
                                                    ->unique('states')
                                                    ->maxLength(255),
                                                Select::make('country_id')
                                                    ->label(__('partners::filament/resources/partner.form.sections.general.address.fields.country'))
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
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ])->columnSpanFull();
    }

    public static function tabs(): Tabs
    {
        return Tabs::make('tabs')
            ->tabs(array_merge(
                [static::salesPurchaseTab()],
                Registry::renderForm('tabs.append'),
            ))
            ->columnSpan(2);
    }

    public static function salesPurchaseTab(): Tab
    {
        return Tab::make(__('partners::filament/resources/partner.form.tabs.sales-purchase.title'))
            ->icon('heroicon-o-currency-dollar')
            ->schema(array_merge([
                Fieldset::make(__('partners::filament/resources/partner.form.tabs.sales-purchase.fieldsets.sales'))
                    ->schema(array_merge([
                        Select::make('user_id')
                            ->label(__('partners::filament/resources/partner.form.tabs.sales-purchase.fields.responsible'))
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: __('partners::filament/resources/partner.form.tabs.sales-purchase.fields.responsible-hint-text')),
                    ], Registry::renderForm('sales.fields')))
                    ->columns(1),

                Fieldset::make(__('partners::filament/resources/partner.form.tabs.sales-purchase.fieldsets.others'))
                    ->schema([
                        TextInput::make('company_registry')
                            ->label(__('partners::filament/resources/partner.form.tabs.sales-purchase.fields.company-id'))
                            ->maxLength(255)
                            ->hintIcon('heroicon-m-question-mark-circle', tooltip: __('partners::filament/resources/partner.form.tabs.sales-purchase.fields.company-id-hint-text')),
                        TextInput::make('reference')
                            ->label(__('partners::filament/resources/partner.form.tabs.sales-purchase.fields.reference'))
                            ->maxLength(255),
                        Select::make('industry_id')
                            ->label(__('partners::filament/resources/partner.form.tabs.sales-purchase.fields.industry'))
                            ->relationship('industry', 'name'),
                    ])
                    ->columns(2),
            ], Registry::renderForm('salesPurchase.append')))
            ->columns(2);
    }

    /**
     * Another contact the user can see with exactly this name, so the form can warn before a duplicate is
     * saved. It never blocks saving: two people can share a name.
     */
    public static function findNamesake(?string $name, ?Model $record): ?Partner
    {
        static $found = [];

        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }

        $cacheKey = $name.'|'.$record?->getKey();

        if (! array_key_exists($cacheKey, $found)) {
            $found[$cacheKey] = Partner::query()
                ->ownership()
                ->where('name', $name)
                ->when($record?->getKey(), fn (Builder $query, int|string $recordId): Builder => $query->whereKeyNot($recordId))
                ->orderBy('id')
                ->first(['id', 'name']);
        }

        return $found[$cacheKey];
    }

    /**
     * The view page of the namesake in the contact screen the user is on (contacts, customers or vendors).
     * Inside a modal on another screen there is no such page, so no link is shown.
     */
    public static function namesakeUrl(mixed $livewire, ?Partner $namesake): ?string
    {
        if (! $namesake || ! $livewire instanceof ResourcePage) {
            return null;
        }

        $resource = $livewire::getResource();

        if (! is_a($resource, PartnerResource::class, true) || ! $resource::hasPage('view') || ! $resource::canView($namesake)) {
            return null;
        }

        return $resource::getUrl('view', ['record' => $namesake]);
    }
}

<?php

namespace Webkul\Crm\Filament\Clusters\Leads\Resources\LeadResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Webkul\Crm\Enums\LeadConversionAction;
use Webkul\Crm\Enums\LeadConversionCustomer;
use Webkul\Crm\Filament\Actions\MergeLeadsBulkAction;
use Webkul\Crm\Filament\Clusters\Leads\Resources\LeadResource;
use Webkul\Crm\Filament\Clusters\Sales\Resources\OpportunityResource;
use Webkul\Crm\Filament\Support\SimilarLeads;
use Webkul\Crm\Models\Lead;
use Webkul\Crm\Services\LeadConverter;
use Webkul\Crm\Services\LeadMerger;
use Webkul\Partner\Enums\AccountType;
use Webkul\Partner\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Sale\Models\Team;
use Webkul\Security\Models\User;

class ConvertToOpportunityAction extends Action
{
    /**
     * The word «company» that Persian company names often start with.
     */
    protected const COMPANY_WORD = 'شرکت';

    /**
     * What company names are compared without: the Arabic forms of ی and ک, the half-space,
     * the zero-width joiner, the kashida, the no-break space and the space.
     *
     * @var array<string, string>
     */
    protected const NAME_REPLACEMENTS = [
        'ي'        => 'ی',
        'ى'        => 'ی',
        'ك'        => 'ک',
        "\u{200C}" => '',
        "\u{200D}" => '',
        "\u{0640}" => '',
        "\u{00A0}" => '',
        ' '        => '',
    ];

    public static function getDefaultName(): ?string
    {
        return 'convertToOpportunity';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('crm::filament/clusters/leads/resources/lead.actions.convert.label'))
            ->icon('heroicon-o-arrow-right-circle')
            ->color('primary')
            ->modalHeading(__('crm::filament/clusters/leads/resources/lead.actions.convert.modal.heading'))
            ->modalSubmitActionLabel(__('crm::filament/clusters/leads/resources/lead.actions.convert.modal.submit'))
            ->modalWidth('lg')
            ->visible(fn (Lead $record): bool => $record->isLead() && ! $record->trashed() && LeadResource::canEdit($record))
            ->fillForm(function (Lead $record): array {
                $match = static::customerMatch($record);

                return [
                    'action'        => LeadConversionAction::CONVERT,
                    'duplicate_ids' => static::mergeableDuplicates($record)->map(fn (Lead $duplicate): int|string => $duplicate->getKey())->values()->all(),
                    'customer'      => match (true) {
                        filled($record->partner_id), static::isSameCustomer($record, $match) => LeadConversionCustomer::LINK,
                        filled($record->company_name) || filled($record->contact_name)      => LeadConversionCustomer::CREATE,
                        default                                                             => LeadConversionCustomer::NONE,
                    },
                    'partner_id' => $record->partner_id ?? ($match['partner'] ?? null)?->getKey(),
                    'user_id'    => $record->user_id,
                    'team_id'    => $record->team_id,
                ];
            })
            ->schema([
                Radio::make('action')
                    ->label(__('crm::filament/clusters/leads/resources/lead.actions.convert.form.action'))
                    ->options(LeadConversionAction::class)
                    ->visible(fn (Lead $record): bool => static::mergeableDuplicates($record)->isNotEmpty())
                    ->required()
                    ->live(),
                CheckboxList::make('duplicate_ids')
                    ->label(__('crm::filament/clusters/leads/resources/lead.actions.convert.form.duplicates'))
                    ->options(fn (Lead $record): array => static::mergeableDuplicates($record)
                        ->mapWithKeys(fn (Lead $duplicate): array => [$duplicate->getKey() => collect([
                            $duplicate->name,
                            $duplicate->isLead() ? __('crm::models/lead.title') : __('crm::models/opportunity.title'),
                            $duplicate->trashed() ? __('crm::filament/clusters/leads/resources/lead/pages/list-leads.tabs.lost') : $duplicate->stage?->name,
                            $duplicate->user?->name,
                        ])->filter()->implode(' · ')])
                        ->all())
                    ->visible(fn (Get $get): bool => $get('action') === LeadConversionAction::MERGE)
                    ->required(fn (Get $get): bool => $get('action') === LeadConversionAction::MERGE),
                Radio::make('customer')
                    ->label(__('crm::filament/clusters/leads/resources/lead.actions.convert.form.customer'))
                    ->options(LeadConversionCustomer::class)
                    ->helperText(function (Lead $record, Get $get): ?string {
                        $match = static::customerMatch($record);

                        if ($match === null
                            || static::isSameCustomer($record, $match)
                            || $get('customer') === LeadConversionCustomer::LINK) {
                            return null;
                        }

                        return __("crm::filament/clusters/leads/resources/lead.actions.convert.form.other-customer-found.{$match['field']}", [
                            'name' => $match['partner']->name,
                        ]);
                    })
                    ->required()
                    ->live(),
                Select::make('partner_id')
                    ->label(__('crm::filament/clusters/leads/resources/lead.actions.convert.form.existing-customer'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search, Lead $record): array => static::customersFor($record)
                        ->where('name', 'like', "%{$search}%")
                        ->limit(50)
                        ->pluck('name', 'id')
                        ->all())
                    ->getOptionLabelUsing(fn ($value, Lead $record): ?string => static::customersFor($record)->find($value)?->name)
                    ->helperText(function (Lead $record, Get $get): ?string {
                        $match = static::customerMatch($record);

                        if (! static::isSameCustomer($record, $match)
                            || (string) $get('partner_id') !== (string) $match['partner']->getKey()) {
                            return null;
                        }

                        return __("crm::filament/clusters/leads/resources/lead.actions.convert.form.existing-customer-found.{$match['field']}");
                    })
                    ->visible(fn (Get $get): bool => $get('customer') === LeadConversionCustomer::LINK)
                    ->required(fn (Get $get): bool => $get('customer') === LeadConversionCustomer::LINK),
                Select::make('user_id')
                    ->label(__('crm::filament/clusters/leads/resources/lead.actions.convert.form.salesperson'))
                    ->options(fn (Lead $record): array => static::salespeopleFor($record)->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                Select::make('team_id')
                    ->label(__('crm::filament/clusters/leads/resources/lead.actions.convert.form.team'))
                    ->options(fn (Lead $record): array => static::teamsFor($record)->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
            ])
            ->action(function (Lead $record, array $data, Action $action): void {
                if ((float) $record->probability >= 100) {
                    Notification::make()
                        ->danger()
                        ->title(__('crm::filament/lead-scoring.convert-100'))
                        ->send();

                    $action->halt();
                }

                $isValid = (($data['customer'] ?? null) !== LeadConversionCustomer::LINK || static::customersFor($record)->whereKey($data['partner_id'] ?? null)->exists())
                    && (blank($data['user_id'] ?? null) || static::salespeopleFor($record)->whereKey($data['user_id'])->exists())
                    && (blank($data['team_id'] ?? null) || static::teamsFor($record)->whereKey($data['team_id'])->exists());

                if (! $isValid) {
                    Notification::make()
                        ->danger()
                        ->title(__('crm::filament/clusters/leads/resources/lead.actions.convert.notification.invalid.title'))
                        ->body(__('crm::filament/clusters/leads/resources/lead.actions.convert.notification.invalid.body'))
                        ->send();

                    $action->halt();
                }

                $duplicates = ($data['action'] ?? LeadConversionAction::CONVERT) === LeadConversionAction::MERGE
                    ? static::mergeableDuplicates($record)->whereIn('id', array_map('intval', (array) ($data['duplicate_ids'] ?? [])))->values()
                    : collect();

                if ($duplicates->isNotEmpty()
                    && ! MergeLeadsBulkAction::canMerge(app(LeadMerger::class)->pickHead(collect([$record, ...$duplicates])), collect([$record, ...$duplicates]))) {
                    Notification::make()
                        ->danger()
                        ->title(__('crm::filament/clusters/leads/resources/lead.actions.convert.notification.invalid.title'))
                        ->send();

                    $action->halt();
                }

                $record = app(LeadConverter::class)->convert($record, $data, $duplicates)->opportunity;

                Notification::make()
                    ->success()
                    ->title(__('crm::filament/clusters/leads/resources/lead.actions.convert.notification.title'))
                    ->body(__('crm::filament/clusters/leads/resources/lead.actions.convert.notification.body', ['name' => $record->name]))
                    ->send();

                $action->redirect(OpportunityResource::getUrl('view', ['record' => $record]));
            });
    }

    public static function mergeableDuplicates(Lead $record): Collection
    {
        $duplicates = SimilarLeads::visibleRecords($record);

        if ($duplicates->isEmpty()) {
            return $duplicates;
        }

        $records = collect([$record, ...$duplicates]);
        $head = app(LeadMerger::class)->pickHead($records);

        return MergeLeadsBulkAction::canMerge($head, $records->reject(fn (Lead $lead): bool => $lead->is($head))->values())
            ? $duplicates
            : collect();
    }

    /**
     * The customers the lead may be linked to: those of the lead's company that the user
     * reaches, plus the customer the lead already has. Used for the options and to check the
     * submitted customer, here and in the new-quotation action.
     */
    public static function customersFor(Lead $record): Builder
    {
        return Partner::query()
            ->where(owned_by_company($record->company_id))
            ->where(ReachableRecord::ownedOrSelected($record->partner_id));
    }

    /**
     * The existing customer a new lead may belong to and the lead detail that found it, as Odoo
     * looks one up before it creates a customer: a company with the lead's company name
     * («name»), then a contact with the lead's e-mail («email»), then one with the lead's phone
     * compared on digits only («phone»). Only customers the user reaches are considered, so a
     * salesperson is never offered someone else's customer.
     *
     * @return array{partner: Partner, field: 'name'|'email'|'phone'}|null
     */
    public static function customerMatch(Lead $record): ?array
    {
        if (filled($record->partner_id)) {
            return null;
        }

        $customers = fn (): Builder => static::customersFor($record)
            ->where('account_type', '!=', AccountType::ADDRESS)
            ->orderBy('id');

        if (($companyName = static::comparableName($record->company_name)) !== '') {
            [$nameSql, $nameBindings] = static::comparableNameSql($customers()->qualifyColumn('name'));

            $company = $customers()
                ->where('account_type', AccountType::COMPANY)
                ->whereRaw("{$nameSql} IN (?, ?)", [...$nameBindings, $companyName, static::COMPANY_WORD.$companyName])
                ->first();

            if ($company) {
                return ['partner' => $company, 'field' => 'name'];
            }
        }

        if ($email = Lead::normalizeEmail($record->email)) {
            $partner = $customers()->whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();

            if ($partner) {
                return ['partner' => $partner, 'field' => 'email'];
            }
        }

        if (! $phone = Lead::sanitizePhone($record->phone)) {
            return null;
        }

        $lastDigits = '%'.substr($phone, -4);

        $partner = $customers()
            ->where(fn (Builder $query): Builder => $query->where('phone', 'like', $lastDigits)->orWhere('mobile', 'like', $lastDigits))
            ->limit(200)
            ->get()
            ->first(fn (Partner $partner): bool => in_array($phone, [Lead::sanitizePhone($partner->phone), Lead::sanitizePhone($partner->mobile)], true));

        return $partner ? ['partner' => $partner, 'field' => 'phone'] : null;
    }

    /**
     * Whether the match is safe to pre-select: a company with the lead's company name, or a
     * contact with the lead's e-mail when the lead names no company. A shared e-mail or office
     * phone of a company with another name is only suggested, since many companies share them.
     *
     * @param  array{partner: Partner, field: string}|null  $match
     */
    public static function isSameCustomer(Lead $record, ?array $match): bool
    {
        return match ($match['field'] ?? null) {
            'name'  => true,
            'email' => static::comparableName($record->company_name) === '',
            default => false,
        };
    }

    /**
     * A company name as it is compared: lower case, without spaces, half-spaces or the
     * kashida, with the Arabic ي and ك read as the Persian ی and ک, and without a leading
     * «شرکت», so «شركت پارس كالا» and «پارس‌کالا» are the same company.
     */
    public static function comparableName(?string $name): string
    {
        $name = strtr(mb_strtolower(trim((string) $name)), static::NAME_REPLACEMENTS);

        $name = (string) preg_replace('/\s+/u', '', $name);

        return str_starts_with($name, static::COMPANY_WORD) ? substr($name, strlen(static::COMPANY_WORD)) : $name;
    }

    /**
     * The SQL form of comparableName() for a name column, without the «شرکت» step: callers
     * compare it with the name both with and without that word in front.
     *
     * @return array{0: string, 1: list<string>}
     */
    protected static function comparableNameSql(string $column): array
    {
        $sql = "LOWER({$column})";
        $bindings = [];

        foreach (static::NAME_REPLACEMENTS as $search => $replace) {
            $sql = "REPLACE({$sql}, ?, ?)";
            $bindings[] = $search;
            $bindings[] = $replace;
        }

        return [$sql, $bindings];
    }

    public static function teamsFor(Lead $record): Builder
    {
        return Team::query()->where(owned_by_company($record->company_id));
    }

    public static function salespeopleFor(Lead $record): Builder
    {
        return User::query()
            ->where('is_active', true)
            ->when($record->company_id, fn (Builder $query): Builder => $query->where(fn (Builder $query): Builder => $query
                ->where('default_company_id', $record->company_id)
                ->orWhereHas('allowedCompanies', fn (Builder $query): Builder => $query->whereKey($record->company_id))));
    }
}

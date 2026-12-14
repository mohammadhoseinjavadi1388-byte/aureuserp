<?php

namespace Webkul\Accounting\Filament\Clusters\Reporting\Pages;

use Barryvdh\DomPDF\Facade\Pdf;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Maatwebsite\Excel\Facades\Excel;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Models\Account;
use Webkul\Account\Models\Journal;
use Webkul\Account\Models\MoveLine;
use Webkul\Accounting\Filament\Clusters\Reporting;
use Webkul\Accounting\Filament\Clusters\Reporting\Pages\Concerns\NamesExportFiles;
use Webkul\Accounting\Filament\Clusters\Reporting\Pages\Concerns\NormalizeDateFilter;
use Webkul\Accounting\Filament\Clusters\Reporting\Pages\Concerns\ShowsCurrencyNotice;
use Webkul\Accounting\Filament\Clusters\Reporting\Pages\Exports\GeneralLedgerExport;
use Webkul\Accounting\Support\CompanyRateMap;

class GeneralLedger extends Page implements HasForms
{
    use HasFiltersForm, HasPageShield, InteractsWithForms, NormalizeDateFilter;
    use NamesExportFiles, ShowsCurrencyNotice;

    protected string $view = 'accounting::filament.clusters.reporting.pages.general-ledger';

    protected static ?string $cluster = Reporting::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static ?int $navigationSort = 3;

    public ?array $data = [];

    public array $expandedAccounts = [];

    public array $loadedMoveLines = [];

    public ?int $loadingAccountId = null;

    protected static function getPagePermission(): ?string
    {
        return 'page_accounting_general_ledger';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('accounting::filament/clusters/reporting.pages.general-ledger.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/reporting.pages.general-ledger.navigation.title');
    }

    public function getTitle(): string
    {
        return __('accounting::filament/clusters/reporting.pages.general-ledger.navigation.title');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('excel')
                ->label(__('accounting::filament/clusters/reporting.pages.general-ledger.actions.export-excel'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->action(function () {
                    $data = $this->generalLedgerData;

                    return Excel::download(
                        new GeneralLedgerExport(
                            $data['accounts'],
                            $data['date_from'],
                            $data['date_to'],
                            fn ($accountId) => $this->getAccountMoves($accountId),
                            $this->expandedAccounts
                        ),
                        'general-ledger-'.$this->exportFileDate($data['date_from']).'-'.$this->exportFileDate($data['date_to']).'.xlsx'
                    );
                }),
            Action::make('pdf')
                ->label(__('accounting::filament/clusters/reporting.pages.general-ledger.actions.export-pdf'))
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->action(function () {
                    $data = $this->generalLedgerData;
                    $getAccountMoves = fn ($accountId) => $this->getAccountMoves($accountId);

                    $pdf = Pdf::loadView('accounting::filament.clusters.reporting.pages.pdfs.general-ledger', [
                        'data'             => $data,
                        'getAccountMoves'  => $getAccountMoves,
                        'expandedAccounts' => $this->expandedAccounts,
                        'currency'         => $this->reportCurrencyCode(),
                    ])->setPaper('a4', 'landscape');

                    return response()->streamDownload(function () use ($pdf) {
                        echo $pdf->output();
                    }, 'general-ledger-'.$this->exportFileDate($data['date_from']).'-'.$this->exportFileDate($data['date_to']).'.pdf');
                }),
        ];
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make()
                ->columns([
                    'default' => 1,
                    'sm'      => 2,
                ])
                ->schema([
                    $this->reportDateRangePicker(__('accounting::filament/clusters/reporting.pages.general-ledger.filters.date-range'))
                        ->afterStateUpdated(fn () => $this->resetExpandedState()),

                    Select::make('journals')
                        ->label(__('accounting::filament/clusters/reporting.pages.general-ledger.filters.journals'))
                        ->multiple()
                        ->options(Journal::pluck('name', 'id'))
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(fn () => $this->resetExpandedState()),
                ])
                ->columnSpanFull(),
        ];
    }

    protected function getFormStatePath(): string
    {
        return 'data';
    }

    #[Computed]
    public function generalLedgerData(): array
    {
        $dateRange = $this->parseDateRange();
        $dateFrom = $dateRange ? Carbon::parse($dateRange[0]) : $this->defaultReportPeriod('year')[0];
        $dateTo = $dateRange ? Carbon::parse($dateRange[1]) : now();

        $journalIds = $this->form->getState()['journals'] ?? [];
        $rateMap = CompanyRateMap::make(date: $dateTo->toDateString());

        $balance = $rateMap->weight('accounts_account_move_lines.balance');
        $debit = $rateMap->weight('accounts_account_move_lines.debit');
        $credit = $rateMap->weight('accounts_account_move_lines.credit');

        $accountsQuery = Account::select(
            'accounts_accounts.id',
            'accounts_accounts.code',
            'accounts_accounts.name',
            'accounts_accounts.account_type',
            DB::raw("COALESCE(SUM(CASE WHEN accounts_account_moves.date < ? THEN {$balance} ELSE 0 END), 0) as opening_balance"),
            DB::raw("COALESCE(SUM(CASE WHEN accounts_account_moves.date BETWEEN ? AND ? THEN {$debit} ELSE 0 END), 0) as period_debit"),
            DB::raw("COALESCE(SUM(CASE WHEN accounts_account_moves.date BETWEEN ? AND ? THEN {$credit} ELSE 0 END), 0) as period_credit"),
            DB::raw("COALESCE(SUM(CASE WHEN accounts_account_moves.date <= ? THEN {$balance} ELSE 0 END), 0) as ending_balance")
        )
            ->leftJoin('accounts_account_move_lines', 'accounts_accounts.id', '=', 'accounts_account_move_lines.account_id')
            ->leftJoin('accounts_account_moves', function ($join) use ($rateMap) {
                $join->on('accounts_account_move_lines.move_id', '=', 'accounts_account_moves.id')
                    ->where('accounts_account_moves.state', MoveState::POSTED)
                    ->whereIn('accounts_account_moves.company_id', $rateMap->companyIds());
            })
            ->addBinding([$dateFrom, $dateFrom, $dateTo, $dateFrom, $dateTo, $dateTo], 'select')
            ->groupBy('accounts_accounts.id', 'accounts_accounts.code', 'accounts_accounts.name', 'accounts_accounts.account_type')
            ->havingRaw('COALESCE(SUM(CASE WHEN accounts_account_moves.date <= ? THEN accounts_account_move_lines.balance ELSE 0 END), 0) != 0', [$dateTo])
            ->orderBy('accounts_accounts.code');

        if (! empty($journalIds)) {
            $accountsQuery->whereIn('accounts_account_moves.journal_id', $journalIds);
        }

        return [
            'accounts'  => $accountsQuery->get(),
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ];
    }

    public function toggleAccountLines($accountId): void
    {
        if (in_array($accountId, $this->expandedAccounts)) {
            $this->expandedAccounts = array_values(array_diff($this->expandedAccounts, [$accountId]));
        } else {
            $this->expandedAccounts[] = $accountId;

            if (! isset($this->loadedMoveLines[$accountId])) {
                $this->loadedMoveLines[$accountId] = $this->fetchAccountMoves($accountId);
            }
        }
    }

    public function isAccountExpanded($accountId): bool
    {
        return in_array($accountId, $this->expandedAccounts);
    }

    public function expandAll(): void
    {
        $data = $this->generalLedgerData;
        $this->expandedAccounts = $data['accounts']->pluck('id')->toArray();

        foreach ($this->expandedAccounts as $accountId) {
            if (! isset($this->loadedMoveLines[$accountId])) {
                $this->loadedMoveLines[$accountId] = $this->fetchAccountMoves($accountId);
            }
        }
    }

    public function collapseAll(): void
    {
        $this->expandedAccounts = [];
    }

    public function resetExpandedState(): void
    {
        $this->expandedAccounts = [];

        $this->loadedMoveLines = [];
    }

    public function getAccountMoves($accountId): array
    {
        if (! isset($this->loadedMoveLines[$accountId])) {
            $this->loadedMoveLines[$accountId] = $this->fetchAccountMoves($accountId);
        }

        return $this->loadedMoveLines[$accountId];
    }

    protected function fetchAccountMoves($accountId): array
    {
        $dateRange = $this->parseDateRange();
        $dateFrom = $dateRange ? Carbon::parse($dateRange[0]) : $this->defaultReportPeriod('year')[0];
        $dateTo = $dateRange ? Carbon::parse($dateRange[1]) : now();
        $journalIds = $this->form->getState()['journals'] ?? [];
        $rateMap = CompanyRateMap::make(date: $dateTo->toDateString());

        $query = MoveLine::select(
            'accounts_account_move_lines.*',
            'accounts_account_moves.name as move_name',
            'accounts_account_moves.move_type',
            'accounts_account_moves.date',
            'accounts_account_moves.reference as ref',
            'accounts_journals.name as journal_name',
            'partners_partners.name as partner_name'
        )
            ->join('accounts_account_moves', 'accounts_account_move_lines.move_id', '=', 'accounts_account_moves.id')
            ->leftJoin('accounts_journals', 'accounts_account_moves.journal_id', '=', 'accounts_journals.id')
            ->leftJoin('partners_partners', 'accounts_account_move_lines.partner_id', '=', 'partners_partners.id')
            ->where('accounts_account_move_lines.account_id', $accountId)
            ->where('accounts_account_moves.state', MoveState::POSTED)
            ->whereIn('accounts_account_moves.company_id', $rateMap->companyIds())
            ->whereBetween('accounts_account_moves.date', [$dateFrom, $dateTo])
            ->orderBy('accounts_account_moves.date')
            ->orderBy('accounts_account_moves.id');

        if (! empty($journalIds)) {
            $query->whereIn('accounts_account_moves.journal_id', $journalIds);
        }

        return $query->get()->toArray();
    }
}

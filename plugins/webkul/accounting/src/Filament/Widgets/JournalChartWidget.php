<?php

namespace Webkul\Accounting\Filament\Widgets;

use App\Support\JalaliDate;
use App\Support\PeriodLabel;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Component;
use Webkul\Account\Enums\JournalType;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Enums\MoveType;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\MoveLine;
use Webkul\Account\Models\Payment;
use Webkul\Account\Models\PaymentMethodLine;
use Webkul\Account\Settings\DefaultAccountSettings;
use Webkul\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource;
use Webkul\Accounting\Filament\Clusters\Accounting\Resources\JournalItemResource;
use Webkul\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource;
use Webkul\Accounting\Filament\Clusters\Customers\Resources\PaymentResource;
use Webkul\Accounting\Filament\Clusters\Vendors\Resources\BillResource;
use Webkul\Accounting\Support\OpenDocuments;
use Webkul\Support\Filament\Concerns\HasChartTheme;

class JournalChartWidget extends Component
{
    use HasChartTheme;

    public ?object $journal = null;

    public function mount(object $journal): void
    {
        $this->journal = $journal;
    }

    /**
     * @return array{stats: array<string, array<string, mixed>>, checks: array<int, mixed>, actions: array<int, array{label: string, url: ?string}>}
     */
    public function getDashboardData(): array
    {
        return [
            'stats' => match ($this->journal->type) {
                JournalType::SALE     => $this->getSaleStats(),
                JournalType::PURCHASE => $this->getPurchaseStats(),
                JournalType::GENERAL  => $this->getGeneralStats(),
                default               => $this->getLiquidityStats(),
            },
            'checks'  => [],
            'actions' => $this->getActions(),
        ];
    }

    /**
     * Customer invoices: drafts, money still due (credit notes lower it) and overdue invoices.
     *
     * @return array<string, array<string, mixed>>
     */
    private function getSaleStats(): array
    {
        $unpaidInvoices = OpenDocuments::unpaid($this->getDocumentQuery(MoveType::OUT_INVOICE));
        $unpaidCreditNotes = OpenDocuments::unpaid($this->getDocumentQuery(MoveType::OUT_REFUND));

        return [
            'to_validate' => $this->getDraftStat(MoveType::OUT_INVOICE),
            'unpaid'      => $this->makeStat(
                label: __('accounting::filament/widgets/journal-chart-widget.stats.unpaid'),
                url: $this->getUrl('index', ['activeTableView' => 'unpaid']),
                count: (clone $unpaidInvoices)->count(),
                amount: (float) (clone $unpaidInvoices)->sum('amount_residual') - (float) $unpaidCreditNotes->sum('amount_residual'),
            ),
            'late' => $this->getOverdueStat(MoveType::OUT_INVOICE),
        ];
    }

    /**
     * Vendor bills: drafts, overdue bills and money still to pay (vendor refunds lower it).
     *
     * @return array<string, array<string, mixed>>
     */
    private function getPurchaseStats(): array
    {
        $billsToPay = OpenDocuments::toPay($this->getDocumentQuery(MoveType::IN_INVOICE));
        $refundsToReceive = OpenDocuments::toPay($this->getDocumentQuery(MoveType::IN_REFUND));

        return [
            'to_validate' => $this->getDraftStat(MoveType::IN_INVOICE),
            'late'        => $this->getOverdueStat(MoveType::IN_INVOICE),
            'to_pay'      => $this->makeStat(
                label: __('accounting::filament/widgets/journal-chart-widget.stats.to-pay'),
                url: $this->getUrl('index', ['activeTableView' => 'to_pay']),
                count: (clone $billsToPay)->count(),
                amount: (float) (clone $billsToPay)->sum('amount_residual') - (float) $refundsToReceive->sum('amount_residual'),
            ),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getGeneralStats(): array
    {
        return [
            'entries_count' => [
                'label' => __('accounting::filament/widgets/journal-chart-widget.stats.entries'),
                'url'   => $this->getUrl('index'),
                'value' => Move::query()->where('journal_id', $this->journal->id)->count(),
            ],
        ];
    }

    /**
     * Bank and cash journals: money received, money paid out and what is left, read from the
     * journal's money accounts so incoming and outgoing payments are never added together.
     *
     * @return array<string, array<string, mixed>>
     */
    private function getLiquidityStats(): array
    {
        $movements = $this->getLiquidityMovements();
        $moneyIn = (float) $movements->where('net', '>', 0)->sum('net');
        $moneyOut = abs((float) $movements->where('net', '<', 0)->sum('net'));

        return [
            'money_in' => $this->makeStat(
                label: __('accounting::filament/widgets/journal-chart-widget.stats.money-in'),
                url: $this->getLiquidityItemsUrl('debit'),
                amount: $moneyIn,
            ),
            'money_out' => $this->makeStat(
                label: __('accounting::filament/widgets/journal-chart-widget.stats.money-out'),
                url: $this->getLiquidityItemsUrl('credit'),
                amount: $moneyOut,
            ),
            'balance' => $this->makeStat(
                label: __('accounting::filament/widgets/journal-chart-widget.stats.balance'),
                amount: $moneyIn - $moneyOut,
                alwaysVisible: $movements->isNotEmpty(),
            ),
        ];
    }

    /**
     * The posted journal items of this journal on its money accounts, where the bank and cash
     * figures come from, with only the money received (`debit`) or only the money paid out
     * (`credit`), so the list total matches the card. No link for a user who cannot open
     * journal items.
     */
    private function getLiquidityItemsUrl(string $side): ?string
    {
        $accountIds = $this->getLiquidityAccountIds();

        if ($accountIds === []
            || ! JournalItemResource::canViewAny()) {
            return null;
        }

        return JournalItemResource::getUrl('index', [
            'activeTableView' => 'posted',
            'filters'         => ['queryBuilder' => ['rules' => [
                'journal' => ['type' => 'journal', 'data' => ['operator' => 'isRelatedTo', 'settings' => ['values' => [(string) $this->journal->id]]]],
                'account' => ['type' => 'account', 'data' => ['operator' => 'isRelatedTo', 'settings' => ['values' => array_map('strval', $accountIds)]]],
                $side     => ['type' => $side, 'data' => ['operator' => 'equals.inverse', 'settings' => ['number' => 0]]],
            ]]],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function getDraftStat(MoveType $moveType): array
    {
        $drafts = $this->getDocumentQuery($moveType)->where('state', MoveState::DRAFT);

        return $this->makeStat(
            label: __('accounting::filament/widgets/journal-chart-widget.stats.to-validate'),
            url: $this->getUrl('index', ['activeTableView' => 'draft']),
            count: (clone $drafts)->count(),
            amount: (float) $drafts->sum('amount_total'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function getOverdueStat(MoveType $moveType): array
    {
        $overdue = OpenDocuments::overdue($this->getDocumentQuery($moveType));

        return $this->makeStat(
            label: __('accounting::filament/widgets/journal-chart-widget.stats.late'),
            url: $this->getUrl('index', ['activeTableView' => 'overdue']),
            count: (clone $overdue)->count(),
            amount: (float) $overdue->sum('amount_residual'),
        );
    }

    /**
     * @return array{label: string, url: ?string, value: ?int, amount: float, formatted_amount: string, visible: bool}
     */
    private function makeStat(string $label, float $amount, ?string $url = null, ?int $count = null, bool $alwaysVisible = false): array
    {
        return [
            'label'            => $label,
            'url'              => $url,
            'value'            => $count,
            'amount'           => $amount,
            'formatted_amount' => money($amount, $this->currencyCode()),
            'visible'          => $alwaysVisible || ($count ?? 0) > 0 || round($amount, 6) != 0,
        ];
    }

    private function getDocumentQuery(MoveType $moveType): Builder
    {
        return Move::query()
            ->where('journal_id', $this->journal->id)
            ->where('move_type', $moveType);
    }

    /**
     * The net change of the journal's money accounts in each posted entry, oldest first. An entry
     * that only moves money between two of those accounts nets to zero and is left out.
     *
     * @return Collection<int, array{date: Carbon, net: float}>
     */
    private function getLiquidityMovements(): Collection
    {
        $accountIds = $this->getLiquidityAccountIds();

        if ($accountIds === []) {
            return collect();
        }

        return MoveLine::query()
            ->selectRaw('move_id, MIN(date) as movement_date, SUM(balance) as net')
            ->whereHas('move', fn (Builder $query): Builder => $query
                ->where('journal_id', $this->journal->id)
                ->where('state', MoveState::POSTED))
            ->whereIn('account_id', $accountIds)
            ->groupBy('move_id')
            ->get()
            ->map(fn (MoveLine $line): array => [
                'date' => Carbon::parse($line->movement_date)->startOfDay(),
                'net'  => (float) $line->net,
            ])
            ->filter(fn (array $movement): bool => round($movement['net'], 6) != 0)
            ->sortBy(fn (array $movement): int => $movement['date']->getTimestamp())
            ->values();
    }

    /**
     * The accounts that hold this journal's money: its own account, the accounts of its payment
     * methods, and the outstanding receipts and payments accounts its payments post to.
     *
     * @return array<int, int>
     */
    private function getLiquidityAccountIds(): array
    {
        $defaultAccountSettings = app(DefaultAccountSettings::class);

        return collect([
            $this->journal->default_account_id,
            $defaultAccountSettings->account_journal_payment_debit_account_id,
            $defaultAccountSettings->account_journal_payment_credit_account_id,
        ])
            ->merge(PaymentMethodLine::query()->where('journal_id', $this->journal->id)->pluck('payment_account_id'))
            ->merge(Payment::query()->where('journal_id', $this->journal->id)->distinct()->pluck('outstanding_account_id'))
            ->filter()
            ->map(fn (mixed $accountId): int => (int) $accountId)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The journal's own currency, or its company's currency when the journal has none.
     */
    private function currencyCode(): ?string
    {
        return $this->journal->currency?->name ?? $this->journal->company?->currency?->name;
    }

    private function getUrl(string $name, array $parameters = []): ?string
    {
        return match ($this->journal->type) {
            JournalType::SALE     => InvoiceResource::getUrl($name, $parameters),
            JournalType::PURCHASE => BillResource::getUrl($name, $parameters),
            JournalType::GENERAL  => JournalEntryResource::getUrl($name, $parameters),
            default               => PaymentResource::getUrl($name, $parameters),
        };
    }

    /**
     * @return array<int, array{label: string, url: ?string}>
     */
    private function getActions(): array
    {
        return match ($this->journal->type) {
            JournalType::GENERAL  => [['label' => __('accounting::filament/widgets/journal-chart-widget.actions.new-entry'), 'url' => $this->getUrl('create')]],
            JournalType::SALE     => [['label' => __('accounting::filament/widgets/journal-chart-widget.actions.new-invoice'), 'url' => $this->getUrl('create')]],
            JournalType::PURCHASE => [['label' => __('accounting::filament/widgets/journal-chart-widget.actions.new-bill'), 'url' => $this->getUrl('create')]],
            default               => [['label' => __('accounting::filament/widgets/journal-chart-widget.actions.new-payment'), 'url' => $this->getUrl('create')]],
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function getChartData(): array
    {
        return $this->isLiquidityJournal()
            ? $this->getLiquidityChartData()
            : $this->getInvoiceChartData();
    }

    private function isLiquidityJournal(): bool
    {
        return in_array($this->journal->type, [
            JournalType::BANK,
            JournalType::CASH,
            JournalType::CREDIT_CARD,
        ]);
    }

    /**
     * The journal's money balance at the end of each day with movements in the last six weeks,
     * starting from the balance carried in from before them.
     *
     * @return array<string, mixed>
     */
    private function getLiquidityChartData(): array
    {
        $start = $this->getWeekStart(now()->subWeeks(5));
        $end = $this->getWeekEnd(now());

        $movements = $this->getLiquidityMovements();

        $runningBalance = (float) $movements
            ->filter(fn (array $movement): bool => $movement['date']->lt($start))
            ->sum('net');

        $labels = [];
        $balances = [];

        $movementsByDay = $movements
            ->filter(fn (array $movement): bool => $movement['date']->between($start, $end))
            ->groupBy(fn (array $movement): string => $movement['date']->format('Y-m-d'));

        foreach ($movementsByDay as $day => $dayMovements) {
            $runningBalance += (float) $dayMovements->sum('net');

            $labels[] = PeriodLabel::day(Carbon::parse($day), 'd M');
            $balances[] = round($runningBalance, 2);
        }

        return [
            'type'     => 'line',
            'labels'   => $labels,
            'datasets' => [
                [
                    'label'       => __('accounting::filament/widgets/journal-chart-widget.chart.balance'),
                    'data'        => $balances,
                    'borderColor' => $this->brandColor('info'),
                    'tension'     => 0.3,
                    'fill'        => false,
                ],
            ],
        ];
    }

    /**
     * Money still due on invoices or bills, grouped by due week. Credit notes and refunds are
     * left out, so the overdue bar matches the «late» figure above the chart.
     *
     * @return array<string, mixed>
     */
    private function getInvoiceChartData(): array
    {
        $now = now();

        $thisWeekStart = $this->getWeekStart($now);
        $thisWeekEnd = $this->getWeekEnd($now);

        $prevWeekStart = $this->getWeekStart($now->copy()->subWeek());
        $prevWeekEnd = $this->getWeekEnd($now->copy()->subWeek());

        $nextWeekStart = $this->getWeekStart($now->copy()->addWeek());
        $nextWeekEnd = $this->getWeekEnd($now->copy()->addWeek());

        $futureWeekStart = $this->getWeekStart($now->copy()->addWeeks(2));
        $futureWeekEnd = $this->getWeekEnd($now->copy()->addWeeks(2));

        $labels = [
            __('accounting::filament/widgets/journal-chart-widget.chart.overdue'),
            PeriodLabel::day($prevWeekStart, 'd M').' - '.PeriodLabel::day($prevWeekEnd, 'd M'),
            __('accounting::filament/widgets/journal-chart-widget.chart.this-week'),
            PeriodLabel::day($nextWeekStart, 'd M').' - '.PeriodLabel::day($nextWeekEnd, 'd M'),
            PeriodLabel::day($futureWeekStart, 'd M').' - '.PeriodLabel::day($futureWeekEnd, 'd M'),
            __('accounting::filament/widgets/journal-chart-widget.chart.not-due'),
        ];

        $late = array_fill(0, 6, 0);
        $onTime = array_fill(0, 6, 0);

        $invoiceType = match ($this->journal->type) {
            JournalType::SALE     => MoveType::OUT_INVOICE,
            JournalType::PURCHASE => MoveType::IN_INVOICE,
            default               => null,
        };

        $moves = OpenDocuments::toPay(Move::query()->where('journal_id', $this->journal->id))
            ->when($invoiceType, fn (Builder $query): Builder => $query->where('move_type', $invoiceType))
            ->where('amount_residual', '>', 0)
            ->get();

        foreach ($moves as $move) {
            $residual = (float) $move->amount_residual;
            $due = Carbon::parse($move->invoice_date_due);
            $isLate = $due->lt(today());

            if ($isLate) {
                $late[0] += $residual;
            } elseif ($due->between($prevWeekStart, $prevWeekEnd)) {
                $onTime[1] += $residual;
            } elseif ($due->between($thisWeekStart, $thisWeekEnd)) {
                $onTime[2] += $residual;
            } elseif ($due->between($nextWeekStart, $nextWeekEnd)) {
                $onTime[3] += $residual;
            } elseif ($due->between($futureWeekStart, $futureWeekEnd)) {
                $onTime[4] += $residual;
            } else {
                $onTime[5] += $residual;
            }
        }

        return [
            'type'     => 'bar',
            'labels'   => $labels,
            'datasets' => [
                [
                    'label'           => __('accounting::filament/widgets/journal-chart-widget.chart.overdue'),
                    'data'            => $late,
                    'backgroundColor' => $this->brandColor('danger'),
                ], [
                    'label'           => __('accounting::filament/widgets/journal-chart-widget.chart.on-time'),
                    'data'            => $onTime,
                    'backgroundColor' => $this->brandColor('success'),
                ],
            ],
        ];
    }

    /**
     * Iranian weeks run from Saturday to Friday; every other locale keeps Sunday to Saturday.
     */
    private function getFirstDayOfWeek(): int
    {
        return JalaliDate::isActive() ? Carbon::SATURDAY : Carbon::SUNDAY;
    }

    private function getWeekStart(Carbon $date): Carbon
    {
        return $date->copy()->startOfWeek($this->getFirstDayOfWeek());
    }

    private function getWeekEnd(Carbon $date): Carbon
    {
        return $date->copy()->endOfWeek(($this->getFirstDayOfWeek() + 6) % 7);
    }

    public function render(): View
    {
        return view('accounting::filament.widgets.journal-chart-widget', [
            'dashboard' => $this->getDashboardData(),
        ]);
    }
}

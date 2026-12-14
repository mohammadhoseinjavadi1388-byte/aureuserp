<?php

namespace Webkul\Accounting\Filament\Widgets;

use App\Support\PeriodLabel;
use Illuminate\Support\Carbon;
use Livewire\Component;
use Webkul\Account\Enums\JournalType;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Enums\PaymentState;
use Webkul\Account\Models\Move;
use Webkul\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource;
use Webkul\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource;
use Webkul\Accounting\Filament\Clusters\Customers\Resources\PaymentResource;
use Webkul\Accounting\Filament\Clusters\Vendors\Resources\BillResource;
use Webkul\Support\Filament\Concerns\HasChartTheme;

class JournalChartWidget extends Component
{
    use HasChartTheme;

    public ?object $journal = null;

    public function mount($journal)
    {
        $this->journal = $journal;
    }

    public function getDashboardData(): array
    {
        $type = $this->journal->type;
        $baseQuery = Move::query()
            ->where('journal_id', $this->journal->id);

        $data = [
            'stats'   => [],
            'checks'  => [],
            'actions' => [],
        ];

        if ($type === JournalType::SALE) {
            $data['stats'] = [
                'to_validate' => [
                    'label'            => __('accounting::filament/widgets/journal-chart-widget.stats.to-validate'),
                    'url'              => $this->getUrl('index', ['activeTableView' => 'draft']),
                    'value'            => (clone $baseQuery)->where('state', MoveState::DRAFT)->count(),
                    'amount'           => $amount = (clone $baseQuery)->where('state', MoveState::DRAFT)->sum('amount_total'),
                    'formatted_amount' => money($amount, $this->currencyCode()),
                ],
                'unpaid' => [
                    'label' => __('accounting::filament/widgets/journal-chart-widget.stats.unpaid'),
                    'url'   => $this->getUrl('index', ['activeTableView' => 'unpaid']),
                    'value' => (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->where('amount_residual', '>', 0)
                        ->whereNotIn('payment_state', [PaymentState::PAID, PaymentState::IN_PAYMENT])
                        ->count(),
                    'amount' => $amount = (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->where('amount_residual', '>', 0)
                        ->whereNotIn('payment_state', [PaymentState::PAID, PaymentState::IN_PAYMENT])
                        ->sum('amount_residual'),
                    'formatted_amount' => money($amount, $this->currencyCode()),
                ],
                'late' => [
                    'label' => __('accounting::filament/widgets/journal-chart-widget.stats.late'),
                    'url'   => $this->getUrl('index', ['activeTableView' => 'overdue']),
                    'value' => (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->where('payment_state', PaymentState::NOT_PAID)
                        ->where('invoice_date_due', '<', today())
                        ->count(),
                    'amount' => $amount = (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->where('payment_state', PaymentState::NOT_PAID)
                        ->where('invoice_date_due', '<', today())
                        ->sum('amount_residual'),
                    'formatted_amount' => money($amount, $this->currencyCode()),
                ],
                'to_pay' => [
                    'label' => __('accounting::filament/widgets/journal-chart-widget.stats.to-pay'),
                    'url'   => $this->getUrl('index', ['activeTableView' => 'to_pay']),
                    'value' => (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->whereIn('payment_state', [PaymentState::NOT_PAID, PaymentState::PARTIAL])
                        ->count(),
                    'amount' => $amount = (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->whereIn('payment_state', [PaymentState::NOT_PAID, PaymentState::PARTIAL])
                        ->sum('amount_residual'),
                    'formatted_amount' => money($amount, $this->currencyCode()),
                ],
            ];
        } elseif ($type === JournalType::PURCHASE) {
            $data['stats'] = [
                'to_validate' => [
                    'label'            => __('accounting::filament/widgets/journal-chart-widget.stats.to-validate'),
                    'url'              => $this->getUrl('index', ['activeTableView' => 'draft']),
                    'value'            => (clone $baseQuery)->where('state', MoveState::DRAFT)->count(),
                    'amount'           => $amount = (clone $baseQuery)->where('state', MoveState::DRAFT)->sum('amount_total'),
                    'formatted_amount' => money($amount, $this->currencyCode()),
                ],
                'late' => [
                    'label' => __('accounting::filament/widgets/journal-chart-widget.stats.late'),
                    'url'   => $this->getUrl('index', ['activeTableView' => 'overdue']),
                    'value' => (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->where('payment_state', PaymentState::NOT_PAID)
                        ->where('invoice_date_due', '<', today())
                        ->count(),
                    'amount' => $amount = (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->where('payment_state', PaymentState::NOT_PAID)
                        ->where('invoice_date_due', '<', today())
                        ->sum('amount_residual'),
                    'formatted_amount' => money($amount, $this->currencyCode()),
                ],
                'to_pay' => [
                    'label' => __('accounting::filament/widgets/journal-chart-widget.stats.to-pay'),
                    'url'   => $this->getUrl('index', ['activeTableView' => 'to_pay']),
                    'value' => (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->whereIn('payment_state', [PaymentState::NOT_PAID, PaymentState::PARTIAL])
                        ->count(),
                    'amount' => $amount = (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->whereIn('payment_state', [PaymentState::NOT_PAID, PaymentState::PARTIAL])
                        ->sum('amount_residual'),
                    'formatted_amount' => money($amount, $this->currencyCode()),
                ],
            ];
        } elseif ($type === JournalType::GENERAL) {
            $data['stats'] = [
                'entries_count' => [
                    'label' => __('accounting::filament/widgets/journal-chart-widget.stats.entries'),
                    'value' => (clone $baseQuery)->count(),
                ],
            ];
        } else {
            $data['stats'] = [
                'payments' => [
                    'label'  => __('accounting::filament/widgets/journal-chart-widget.stats.payments'),
                    'url'    => $this->getUrl('index'),
                    'value'  => null,
                    'amount' => $amount = (clone $baseQuery)
                        ->where('state', MoveState::POSTED)
                        ->sum('amount_total'),
                    'formatted_amount' => money($amount, $this->currencyCode()),
                ],
            ];
        }

        $data['actions'] = $this->getActions();

        return $data;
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

    private function getActions(): array
    {
        return match ($this->journal->type) {
            JournalType::GENERAL  => [['label' => __('accounting::filament/widgets/journal-chart-widget.actions.new-entry'), 'url' => $this->getUrl('create')]],
            JournalType::SALE     => [['label' => __('accounting::filament/widgets/journal-chart-widget.actions.new-invoice'), 'url' => $this->getUrl('create')]],
            JournalType::PURCHASE => [['label' => __('accounting::filament/widgets/journal-chart-widget.actions.new-bill'), 'url' => $this->getUrl('create')]],
            default               => [['label' => __('accounting::filament/widgets/journal-chart-widget.actions.new-payment'), 'url' => $this->getUrl('create')]],
        };
    }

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

    private function getLiquidityChartData(): array
    {
        $start = now()->subWeeks(5)->startOfWeek();
        $end = now()->endOfWeek();

        $moves = Move::query()
            ->where('journal_id', $this->journal->id)
            ->where('state', MoveState::POSTED)
            ->whereBetween('date', [$start, $end])
            ->orderBy('date')
            ->get();

        $labels = [];
        $balances = [];
        $runningBalance = 0;

        foreach ($moves->groupBy(fn ($m) => Carbon::parse($m->date)->format('Y-m-d')) as $week => $weekMoves) {
            $labels[] = PeriodLabel::day(Carbon::parse($week), 'd M');

            foreach ($weekMoves as $move) {
                $runningBalance += (float) $move->amount_total;
            }

            $balances[] = $runningBalance;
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

    private function getInvoiceChartData(): array
    {
        $now = now();

        $thisWeekStart = $now->copy()->startOfWeek(Carbon::SUNDAY);
        $thisWeekEnd = $now->copy()->endOfWeek(Carbon::SATURDAY);

        $prevWeekStart = $now->copy()->subWeek()->startOfWeek(Carbon::SUNDAY);
        $prevWeekEnd = $now->copy()->subWeek()->endOfWeek(Carbon::SATURDAY);

        $nextWeekStart = $now->copy()->addWeek()->startOfWeek(Carbon::SUNDAY);
        $nextWeekEnd = $now->copy()->addWeek()->endOfWeek(Carbon::SATURDAY);

        $futureWeekStart = $now->copy()->addWeeks(2)->startOfWeek(Carbon::SUNDAY);
        $futureWeekEnd = $now->copy()->addWeeks(2)->endOfWeek(Carbon::SATURDAY);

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

        $moves = Move::query()
            ->where('journal_id', $this->journal->id)
            ->where('state', MoveState::POSTED)
            ->whereIn('payment_state', [PaymentState::NOT_PAID, PaymentState::PARTIAL])
            ->where('amount_residual', '>', 0)
            ->get();

        foreach ($moves as $move) {
            $residual = (float) $move->amount_residual;
            $due = Carbon::parse($move->invoice_date_due);
            $isLate = $due->lt(today());

            if ($due->lt(today())) {
                $late[0] += $residual;
            } elseif ($due->between($prevWeekStart, $prevWeekEnd)) {
                $isLate ? $late[1] += $residual : $onTime[1] += $residual;
            } elseif ($due->between($thisWeekStart, $thisWeekEnd)) {
                $isLate ? $late[2] += $residual : $onTime[2] += $residual;
            } elseif ($due->between($nextWeekStart, $nextWeekEnd)) {
                $isLate ? $late[3] += $residual : $onTime[3] += $residual;
            } elseif ($due->between($futureWeekStart, $futureWeekEnd)) {
                $isLate ? $late[4] += $residual : $onTime[4] += $residual;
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

    public function render()
    {
        return view('accounting::filament.widgets.journal-chart-widget', [
            'dashboard' => $this->getDashboardData(),
        ]);
    }
}

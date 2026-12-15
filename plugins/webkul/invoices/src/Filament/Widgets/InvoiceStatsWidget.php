<?php

namespace Webkul\Invoice\Filament\Widgets;

use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Webkul\Account\Enums\PaymentState;
use Webkul\Invoice\Filament\Widgets\Concerns\HasInvoiceDashboardFilters;

class InvoiceStatsWidget extends BaseWidget
{
    use HasInvoiceDashboardFilters, HasWidgetShield;

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return __('invoices::filament/widgets/invoice-dashboard.invoice-stats.heading');
    }

    protected function getStats(): array
    {
        return [
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.invoice-stats.total'),
                'heroicon-o-currency-dollar',
                'primary',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->scope($start, $end),
                money: true,
            ),
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.invoice-stats.count'),
                'heroicon-o-document-text',
                'info',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->scope($start, $end),
            ),
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.invoice-stats.paid'),
                'heroicon-o-check-circle',
                'success',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->stateScope([PaymentState::PAID], $start, $end),
            ),
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.invoice-stats.unpaid'),
                'heroicon-o-exclamation-circle',
                'warning',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->stateScope([PaymentState::NOT_PAID, PaymentState::PARTIAL], $start, $end),
                higherIsBetter: false,
            ),
            $this->overdueStat(),
        ];
    }

    /**
     * What customers still owe on invoices past their due date, with how many invoices that is.
     * It is a figure for today, so it has no trend against the previous period and ignores the
     * date range; the other filters (customer, salesperson, product) still apply.
     */
    protected function overdueStat(): Stat
    {
        $query = $this->overdueCustomerInvoices();

        $amount = (float) $query->clone()->sum($query->qualifyColumn('amount_residual_signed'));

        $count = $query->count();

        $currency = $this->dashboardCurrency();

        return $this->themedStat(
            __('invoices::filament/widgets/invoice-dashboard.invoice-stats.overdue'),
            'heroicon-o-clock',
            'danger',
            compact_money($amount, $currency),
            $amount,
            0.0,
            title: money($amount, $currency),
        )
            ->description(trans_choice('invoices::filament/widgets/invoice-dashboard.invoice-stats.overdue-count', $count, ['count' => $count]))
            ->descriptionColor($count > 0 ? 'danger' : 'gray');
    }

    protected function scope(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return $this->customerInvoices($start, $end);
    }

    /**
     * Documents in any of the given payment states. A partially paid document is still open,
     * so the unpaid count asks for not paid and partially paid together.
     *
     * @param  array<int, PaymentState>  $states
     */
    protected function stateScope(array $states, ?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $query = $this->scope($start, $end);

        return $query->whereIn($query->qualifyColumn('payment_state'), array_map(fn (PaymentState $state): string => $state->value, $states));
    }
}

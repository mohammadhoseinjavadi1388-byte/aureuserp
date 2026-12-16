<?php

namespace Webkul\Account\Livewire;

use App\Support\JalaliDate;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Webkul\Account\Enums\MoveType;
use Webkul\Account\Facades\Account as AccountFacade;
use Webkul\Account\Filament\Resources\BillResource;
use Webkul\Account\Filament\Resources\CreditNoteResource;
use Webkul\Account\Filament\Resources\InvoiceResource;
use Webkul\Account\Filament\Resources\PaymentResource;
use Webkul\Account\Filament\Resources\RefundResource;
use Webkul\Account\Models\MoveLine;
use Webkul\Account\Models\PartialReconcile;

class InvoiceSummary extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public $record = null;

    public $subtotal = 0;

    public $totalDiscount = 0;

    public $totalTax = 0;

    public $grandTotal = 0;

    public $amountTax = 0;

    public $rounding = 0;

    public $currency = null;

    public $reconcilablePayments = null;

    public $reconciledPayments = null;

    /**
     * Whether the current user may reconcile and unreconcile payments on this move. The page
     * that holds the summary decides it from its own resource; the browser cannot change it.
     */
    #[Locked]
    public bool $canReconcile = false;

    protected $listeners = [
        'itemUpdated'           => 'refreshSummary',
        'refreshInvoiceSummary' => 'refreshFromRecord',
    ];

    public function refreshSummary($totals)
    {
        $this->subtotal = $totals['subtotal'];
        $this->totalTax = $totals['totalTax'];
        $this->grandTotal = $totals['grandTotal'];
        $this->amountTax = $totals['totalTax'];
        $this->rounding = $totals['rounding'];
    }

    public function refreshFromRecord()
    {
        $this->record?->refresh();
    }

    /**
     * Reconciling and unreconciling change the move, so they follow the update permission of
     * the resource whose page holds the summary.
     */
    public static function canReconcileOn(?Model $record, mixed $livewire): bool
    {
        return $record instanceof Model
            && $livewire instanceof Page
            && $livewire::getResource()::canEdit($record);
    }

    /**
     * Only an outstanding line listed in this summary can be reconciled with the move.
     */
    public function reconcileAction(): Action
    {
        return Action::make('reconcile')
            ->label(__('accounts::filament/resources/invoice.summary.actions.reconcile.label'))
            ->icon('heroicon-o-check-circle')
            ->size('xs')
            ->authorize(fn (): bool => $this->canReconcile)
            ->requiresConfirmation()
            ->action(function (array $arguments) {
                $lineId = $arguments['lineId'] ?? null;

                $listedLineIds = collect($this->record?->getReconcilablePayments()['lines'] ?? [])->pluck('id');

                if (! $listedLineIds->contains($lineId)) {
                    return;
                }

                $lines = MoveLine::where('id', $lineId)->get();

                $lines = $lines->merge($this->record->lines->filter(fn ($line) => $line->account_id == $lines->first()->account_id && ! $line->reconciled
                ));

                AccountFacade::reconcile($lines);
            })
            ->after(fn () => $this->js('window.location.reload()'));
    }

    /**
     * Only a payment listed in this summary can be unreconciled from the move.
     */
    public function unReconcileAction(): Action
    {
        return Action::make('unReconcile')
            ->label(__('accounts::filament/resources/invoice.summary.actions.unreconcile.label'))
            ->icon('heroicon-o-x-circle')
            ->size('xs')
            ->authorize(fn (): bool => $this->canReconcile)
            ->requiresConfirmation()
            ->action(function (array $arguments) {
                $partialId = $arguments['partial_id'] ?? null;

                $listedPartialIds = collect($this->record?->getReconciledPayments()['lines'] ?? [])->pluck('partial_id');

                if (! $listedPartialIds->contains($partialId)) {
                    return;
                }

                $partialReconcile = PartialReconcile::find($partialId);

                AccountFacade::unReconcile($partialReconcile);
            })
            ->after(fn () => $this->js('window.location.reload()'));
    }

    public function getResourceUrl($record): ?string
    {
        return match ($record['move_type']) {
            MoveType::OUT_INVOICE => InvoiceResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::IN_INVOICE  => BillResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::OUT_REFUND  => CreditNoteResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::IN_REFUND   => RefundResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::ENTRY       => PaymentResource::getUrl('view', ['record' => $record['account_payment_id']]),
        };
    }

    /**
     * The date of a payment line in the summary: «23 آذر 1405» in Persian, «Dec 14, 2026» elsewhere.
     */
    public function formatPaymentDate(CarbonInterface|string|null $date): string
    {
        if (blank($date)) {
            return '';
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return JalaliDate::isActive()
            ? JalaliDate::format($date, 'j F Y')
            : $date->translatedFormat('M j, Y');
    }

    public function render()
    {
        $this->reconcilablePayments = $this->record?->getReconcilablePayments();

        $this->reconciledPayments = $this->record?->getReconciledPayments();

        return view('accounts::livewire/invoice-summary');
    }
}

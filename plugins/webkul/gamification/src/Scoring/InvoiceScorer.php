<?php

namespace Webkul\Gamification\Scoring;

use Illuminate\Database\Eloquent\Builder;
use Webkul\Account\Enums\AccountType;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Enums\MoveType;
use Webkul\Account\Enums\PaymentState;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\MoveLine;
use Webkul\Account\Models\PartialReconcile;
use Webkul\Account\Models\Payment;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Models\PointEntry;
use Webkul\Gamification\Services\Ledger;
use Webkul\Gamification\Settings\GamificationSettings;
use Webkul\Sale\Models\Order;

/**
 * A customer invoice scores for its salesperson while all of this holds: it is posted,
 * it is fully paid, money was really recorded against it (a payment or a bank-statement
 * line), and no posted credit note takes the whole of it back. The moment one of these
 * stops being true the points go back.
 *
 * Who recorded the money is read from what is reconciled to this invoice, by amount.
 * When the credited person recorded more than half of it themselves, the row is written
 * with no points. A bank-statement match counts as recorded by the system.
 *
 * An invoice of a sales order carries its share of the rule's points, in proportion to
 * the order, so a sale billed in eight instalments is worth the same as a sale billed once.
 */
class InvoiceScorer
{
    public function __construct(protected Ledger $ledger, protected OrderInvoices $links) {}

    public function sync(Move $move): void
    {
        if ($move->move_type !== MoveType::OUT_INVOICE) {
            return;
        }

        $money = $this->isPaid($move) ? $this->moneyReceived($move) : null;

        if ($money === null || $money['total'] <= 0) {
            $this->ledger->reverse(PointRule::InvoicePaid, $move);

            return;
        }

        if ($this->hasStandingAward($move)) {
            return;
        }

        $order = $this->links->orderOf($move);
        $userId = (int) ($order?->user_id ?: $move->invoice_user_id);

        if ($userId === 0) {
            return;
        }

        $this->ledger->award(PointRule::InvoicePaid, $move, $userId, [
            'amount'           => ltrim((string) $move->getRawOriginal('amount_untaxed_signed'), '-') ?: null,
            'team_id'          => $order?->user_id && $order->team_id ? (int) $order->team_id : null,
            'label'            => $move->name,
            'is_self_recorded' => ($money['by'][$userId] ?? 0.0) * 2 > $money['total'],
            ...($order === null ? [] : $this->share($move, $order)),
        ]);
    }

    /**
     * A credit note was posted, reset to draft or cancelled: look at the invoice it takes back again.
     */
    public function creditNoteChanged(Move $creditNote): void
    {
        if ($creditNote->move_type !== MoveType::OUT_REFUND || ! $creditNote->reversed_entry_id) {
            return;
        }

        $invoice = Move::query()->withoutGlobalScopes()->find($creditNote->reversed_entry_id);

        if ($invoice !== null) {
            $this->sync($invoice);
        }
    }

    protected function isPaid(Move $move): bool
    {
        return $move->state === MoveState::POSTED
            && $move->payment_state === PaymentState::PAID
            && ! $this->isFullyCredited($move);
    }

    /**
     * Whether posted credit notes made from this invoice add up to the whole of it.
     */
    protected function isFullyCredited(Move $move): bool
    {
        $credited = (float) Move::query()
            ->withoutGlobalScopes()
            ->where('move_type', MoveType::OUT_REFUND->value)
            ->where('state', MoveState::POSTED->value)
            ->where('reversed_entry_id', $move->getKey())
            ->sum('amount_total');

        $invoiced = abs((float) $move->getRawOriginal('amount_total'));

        return $credited > 0 && abs($credited) + 0.005 >= $invoiced;
    }

    /**
     * One invoice holds one award, whoever its salesperson is today.
     */
    protected function hasStandingAward(Move $move): bool
    {
        return PointEntry::query()
            ->forSubject(PointRule::InvoicePaid, $move)
            ->standing()
            ->exists();
    }

    /**
     * The money reconciled to this invoice from payments and bank-statement lines, in
     * company currency, and how much of it each person recorded. Only the part of a
     * payment that settles this invoice counts, so a grouped payment is split correctly.
     * Credit notes and other journal entries are not money received.
     *
     * The recorder of a payment is whoever created its journal entry: that is written once,
     * while the payment's own creator field is overwritten every time the payment is saved.
     *
     * @return array{total: float, by: array<int, float>}
     */
    protected function moneyReceived(Move $move): array
    {
        $received = ['total' => 0.0, 'by' => []];

        $lineIds = MoveLine::query()
            ->withoutGlobalScopes()
            ->where('move_id', $move->getKey())
            ->whereHas('account', fn (Builder $query) => $query
                ->withoutGlobalScopes()
                ->where('account_type', AccountType::ASSET_RECEIVABLE->value))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($lineIds === []) {
            return $received;
        }

        $parts = PartialReconcile::query()
            ->withoutGlobalScopes()
            ->where(fn (Builder $query) => $query
                ->whereIn('debit_move_id', $lineIds)
                ->orWhereIn('credit_move_id', $lineIds))
            ->get(['id', 'debit_move_id', 'credit_move_id', 'amount']);

        $otherLineOf = fn (PartialReconcile $part): int => in_array((int) $part->debit_move_id, $lineIds, true)
            ? (int) $part->credit_move_id
            : (int) $part->debit_move_id;

        $moveIdByLine = MoveLine::query()
            ->withoutGlobalScopes()
            ->whereIn('id', $parts->map($otherLineOf)->unique()->all())
            ->pluck('move_id', 'id');

        $otherMoves = Move::query()
            ->withoutGlobalScopes()
            ->whereIn('id', $moveIdByLine->unique()->values()->all())
            ->get(['id', 'origin_payment_id', 'statement_line_id', 'creator_id'])
            ->keyBy('id');

        $paymentCreators = Payment::query()
            ->withoutGlobalScopes()
            ->whereIn('id', $otherMoves->pluck('origin_payment_id')->filter()->all())
            ->pluck('creator_id', 'id');

        foreach ($parts as $part) {
            $other = $otherMoves->get($moveIdByLine->get($otherLineOf($part)));

            if ($other === null || (! $other->origin_payment_id && ! $other->statement_line_id)) {
                continue;
            }

            $amount = abs((float) $part->amount);
            $received['total'] += $amount;

            $recordedById = $other->origin_payment_id
                ? (int) ($other->creator_id ?: $paymentCreators->get($other->origin_payment_id))
                : 0;

            if ($recordedById !== 0) {
                $received['by'][$recordedById] = ($received['by'][$recordedById] ?? 0.0) + $amount;
            }
        }

        return $received;
    }

    /**
     * What this invoice is worth as a part of its sales order: the rule's points in
     * proportion to the order's amount, at least 1, and never more than what the order's
     * other invoices have left of the rule's points.
     *
     * @return array{points: int, points_left: int}
     */
    protected function share(Move $move, Order $order): array
    {
        $rulePoints = (int) settings(GamificationSettings::class)->{PointRule::InvoicePaid->pointsSetting()};

        $orderAmount = abs((float) $order->getRawOriginal('amount_untaxed'));
        $invoiceAmount = abs((float) $move->getRawOriginal('amount_untaxed'));

        $part = $orderAmount > 0 ? min(1.0, $invoiceAmount / $orderAmount) : 1.0;

        return [
            'points'      => $rulePoints > 0 ? max(1, (int) round($rulePoints * $part)) : 0,
            'points_left' => max(0, $rulePoints - $this->links->pointsOnOtherInvoices(PointRule::InvoicePaid, $order, $move)),
        ];
    }
}

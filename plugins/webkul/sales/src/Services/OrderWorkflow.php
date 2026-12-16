<?php

namespace Webkul\Sale\Services;

use Illuminate\Support\Facades\DB;
use Webkul\Sale\Enums\InvoiceStatus;
use Webkul\Sale\Enums\OrderState;
use Webkul\Sale\Events\OrderCanceled;
use Webkul\Sale\Events\OrderConfirmed;
use Webkul\Sale\Events\OrderDrafted;
use Webkul\Sale\Events\OrderLocked;
use Webkul\Sale\Events\OrderUnlocked;
use Webkul\Sale\Models\Order;
use Webkul\Sale\Settings\QuotationAndOrderSettings;

class OrderWorkflow
{
    public function __construct(protected QuotationAndOrderSettings $settings) {}

    public function sendByEmail(Order $record, array $data = []): array
    {
        $result = app(OrderMailer::class)->sendQuotation($record, $data);

        if (! empty($result['sent'])) {
            app(OrderCalculator::class)->recompute($record);
        }

        return $result;
    }

    public function toggleLock(Order $record): Order
    {
        $record->update(['locked' => ! $record->locked]);

        $record = app(OrderCalculator::class)->recompute($record);

        $record->locked
            ? OrderLocked::dispatch($record)
            : OrderUnlocked::dispatch($record);

        return $record;
    }

    /**
     * Confirm the quotation in one database transaction, so a failure leaves it a quotation.
     */
    public function confirm(Order $record): Order
    {
        return DB::transaction(function () use ($record): Order {
            $record->update([
                'state'          => OrderState::SALE,
                'invoice_status' => InvoiceStatus::TO_INVOICE,
            ]);

            app(ProcurementRequester::class)->requestForLines($record->lines);

            $record->update(['locked' => $this->settings->enable_lock_confirm_sales]);

            $record = app(OrderCalculator::class)->recompute($record);

            OrderConfirmed::dispatch($record);

            return $record;
        });
    }

    /**
     * Set the order back to a quotation in one database transaction, so a failure leaves it
     * as it was.
     */
    public function backToQuotation(Order $record): Order
    {
        return DB::transaction(function () use ($record): Order {
            $record->update([
                'state'          => OrderState::DRAFT,
                'invoice_status' => InvoiceStatus::NO,
            ]);

            $record = app(OrderCalculator::class)->recompute($record);

            OrderDrafted::dispatch($record);

            return $record;
        });
    }

    /**
     * Cancel the order in one database transaction and send the cancellation e-mail only
     * once that transaction, and any transaction around it, is committed. A failure while
     * cancelling leaves the order unchanged and sends nothing. When the e-mail itself fails,
     * the order stays cancelled and the mail error is thrown to the caller.
     */
    public function cancel(Order $record, array $data = []): Order
    {
        $record = DB::transaction(function () use ($record): Order {
            $record->update([
                'state'          => OrderState::CANCEL,
                'invoice_status' => InvoiceStatus::NO,
            ]);

            $record = app(OrderCalculator::class)->recompute($record);

            app(ProcurementRequester::class)->cancelOperations($record);

            OrderCanceled::dispatch($record);

            return $record;
        });

        if ($data !== []) {
            DB::afterCommit(fn () => app(OrderMailer::class)->sendCancellation($record, $data));
        }

        return $record;
    }
}

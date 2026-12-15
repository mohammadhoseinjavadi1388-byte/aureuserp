<?php

namespace Webkul\Purchase\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use Webkul\Account\Models\Partner;
use Webkul\Purchase\Enums as PurchaseEnums;
use Webkul\Purchase\Events\OrderCanceled;
use Webkul\Purchase\Events\OrderConfirmed;
use Webkul\Purchase\Events\OrderDrafted;
use Webkul\Purchase\Events\OrderLocked;
use Webkul\Purchase\Events\OrderUnlocked;
use Webkul\Purchase\Mail\VendorPurchaseOrderMail;
use Webkul\Purchase\Models\Order;
use Webkul\Purchase\Settings\OrderSettings;
use Webkul\Security\Enums\PermissionType;

class OrderWorkflow
{
    public function __construct(
        protected OrderCalculator $calculator,
        protected ReceiptPlanner $receipts,
        protected DocumentGenerator $documents,
    ) {}

    /**
     * Mail the request for quotation to the vendors and log it in the order's chatter with the
     * PDF that was mailed. The PDF is rendered straight into the chatter folder; when no e-mail
     * goes out it is deleted again.
     */
    public function sendRequestForQuotation(Order $record, array $data): Order
    {
        $pdfPath = $this->documents->requestForQuotationPdf($record, DocumentGenerator::CHATTER_FOLDER);

        if (! $this->mailVendorsOrDiscard($data, $pdfPath)) {
            return $record;
        }

        $record->update(['state' => PurchaseEnums\OrderState::SENT]);

        $record = $this->calculator->recompute($record);

        $this->attachToChatter($record, $data, $pdfPath);

        return $record;
    }

    /**
     * Mail the purchase order to the vendors and log it in the order's chatter with the PDF
     * that was mailed. The PDF is rendered straight into the chatter folder; when no e-mail
     * goes out it is deleted again.
     */
    public function sendOrder(Order $record, array $data): Order
    {
        $pdfPath = $this->documents->purchaseOrderPdf($record, DocumentGenerator::CHATTER_FOLDER);

        if ($this->mailVendorsOrDiscard($data, $pdfPath)) {
            $this->attachToChatter($record, $data, $pdfPath);
        }

        return $record;
    }

    public function countVendorsWithoutEmail(array $vendorIds): int
    {
        return Partner::whereIn('id', $vendorIds)
            ->where(fn ($query) => $query->whereNull('email')->orWhere('email', ''))
            ->count();
    }

    /**
     * Mail the PDF to the vendors and return how many got it. When none did, or the mail
     * failed, the PDF is deleted, so a send leaves no file that nothing links.
     */
    protected function mailVendorsOrDiscard(array $data, string $pdfPath): int
    {
        try {
            $mailed = $this->mailVendors($data, $pdfPath);
        } catch (Throwable $exception) {
            $this->documents->delete($pdfPath);

            throw $exception;
        }

        if ($mailed === 0) {
            $this->documents->delete($pdfPath);
        }

        return $mailed;
    }

    protected function mailVendors(array $data, string $pdfPath): int
    {
        $vendors = Partner::whereIn('id', $data['vendors'])
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get();

        foreach ($vendors as $vendor) {
            Mail::to($vendor->email)->send(new VendorPurchaseOrderMail($data['subject'], $data['message'], $pdfPath));
        }

        return $vendors->count();
    }

    /**
     * Log the sent message in the order's chatter and link the PDF that was mailed, which is
     * already in the chatter folder of the private disk (see DocumentGenerator).
     */
    protected function attachToChatter(Order $record, array $data, string $pdfPath): void
    {
        $message = $record->addMessage([
            'body' => Str::markdown($data['message']),
            'type' => 'comment',
        ]);

        $this->documents->attachToMessage($record, $message, $pdfPath);
    }

    public function confirm(Order $record): Order
    {
        $settings = settings(OrderSettings::class);

        $needsApproval = $settings->enable_order_approval
            && $record->total_amount >= $settings->order_validation_amount;

        if (! $needsApproval || $this->canApprove(Auth::user())) {
            return $this->approve($record, $settings);
        }

        $record->update(['state' => PurchaseEnums\OrderState::TO_APPROVE]);

        return $this->calculator->recompute($record);
    }

    protected function approve(Order $record, OrderSettings $settings): Order
    {
        $record->update([
            'state' => $settings->enable_lock_confirmed_orders
                ? PurchaseEnums\OrderState::DONE
                : PurchaseEnums\OrderState::PURCHASE,
            'approved_at' => now(),
        ]);

        $record = $this->calculator->recompute($record);

        $this->receipts->planForOrder($record);

        $this->calculator->refreshReceiptStatus($record->refresh())->save();

        $record = $record->refresh();

        OrderConfirmed::dispatch($record);

        return $record;
    }

    public function canApprove($user): bool
    {
        return (bool) $user
            && in_array($user->resource_permission, [PermissionType::GLOBAL, PermissionType::GROUP]);
    }

    public function cancel(Order $record): Order
    {
        $record->update([
            'state'                   => PurchaseEnums\OrderState::CANCELED,
            'mail_reminder_confirmed' => false,
        ]);

        $record = $this->calculator->recompute($record);

        $this->receipts->cancelOperations($record);

        OrderCanceled::dispatch($record);

        return $record;
    }

    public function backToDraft(Order $record): Order
    {
        return $this->transitionTo($record, PurchaseEnums\OrderState::DRAFT, OrderDrafted::class);
    }

    public function lock(Order $record): Order
    {
        return $this->transitionTo($record, PurchaseEnums\OrderState::DONE, OrderLocked::class);
    }

    public function unlock(Order $record): Order
    {
        return $this->transitionTo($record, PurchaseEnums\OrderState::PURCHASE, OrderUnlocked::class);
    }

    protected function transitionTo(Order $record, $state, string $event): Order
    {
        $record->update(['state' => $state]);

        $record = $this->calculator->recompute($record);

        $event::dispatch($record);

        return $record;
    }
}

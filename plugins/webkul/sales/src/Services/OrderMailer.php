<?php

namespace Webkul\Sale\Services;

use Exception;
use Webkul\Chatter\Models\Message;
use Webkul\Partner\Models\Partner;
use Webkul\Sale\Enums\OrderState;
use Webkul\Sale\Mail\SaleOrderCancelQuotation;
use Webkul\Sale\Mail\SaleOrderQuotation;
use Webkul\Sale\Models\Order;
use Webkul\Support\Services\EmailService;

class OrderMailer
{
    public function __construct(protected QuotationDocument $documents) {}

    public function sendQuotation(Order $record, array $data): array
    {
        $sent = [];

        $failed = [];

        $chatterCopy = null;

        foreach (Partner::whereIn('id', $data['partners'])->get() as $partner) {
            if (empty($partner->email)) {
                $failed[$partner->name] = __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.failure-reasons.no-email-address');

                continue;
            }

            try {
                $message = $this->deliverQuotation($record, $partner, $data);

                $chatterCopy ??= $this->documents->keepForChatter($data['file'] ?? null);

                if ($chatterCopy) {
                    $this->documents->attachToMessage($record, $message, $chatterCopy);
                }

                $sent[] = $partner->name;
            } catch (Exception $exception) {
                $failed[$partner->name] = __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.failure-reasons.service-error', [
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        if ($sent !== [] && $record->state === OrderState::DRAFT) {
            $record->state = OrderState::SENT;

            $record->save();
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    /**
     * Mail the quotation to one partner and log the mail in the order's chatter. The file
     * comes from the private disk (see QuotationDocument).
     */
    protected function deliverQuotation(Order $record, Partner $partner, array $data): Message
    {
        $view = 'sales::mails.sale-order-quotation';

        $payload = $this->payload($record, $partner, $data, $record->state->getLabel());

        app(EmailService::class)->send(
            mailClass: SaleOrderQuotation::class,
            view: $view,
            payload: $payload,
            attachments: filled($data['file'] ?? null) ? [[
                'disk' => QuotationDocument::DISK,
                'path' => $data['file'],
                'name' => basename($data['file']),
            ]] : []
        );

        return $record->addMessage([
            'from' => ['company' => current_company()->toArray()],
            'body' => view($view, compact('payload'))->render(),
            'type' => 'comment',
        ]);
    }

    public function sendCancellation(Order $record, array $data): void
    {
        $view = 'sales::mails.sale-order-cancel-quotation';

        foreach (Partner::whereIn('id', $data['partners'])->get() as $partner) {
            $payload = $this->payload($record, $partner, $data, __('sales::filament/clusters/orders/resources/quotation.title'));

            app(EmailService::class)->send(
                mailClass: SaleOrderCancelQuotation::class,
                view: $view,
                payload: $payload,
            );

            $record->addMessage([
                'from' => ['company' => current_company()->toArray()],
                'body' => view($view, compact('payload'))->render(),
                'type' => 'comment',
            ]);
        }
    }

    protected function payload(Order $record, ?Partner $partner, array $data, string $modelName): array
    {
        return [
            'record_name' => $record->name,
            'model_name'  => $modelName,
            'subject'     => $data['subject'],
            'description' => $data['description'],
            'to'          => [
                'address' => $partner?->email,
                'name'    => $partner?->name,
            ],
        ];
    }
}

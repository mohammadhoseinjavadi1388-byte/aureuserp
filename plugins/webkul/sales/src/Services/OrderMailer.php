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

    /**
     * Mail the quotation to the chosen partners. With `attach_quotation` the quotation PDF is
     * rendered now, once for all recipients, straight into the chatter folder, and linked to
     * each logged message; when no mail goes out it is deleted again, so opening and closing
     * the send dialog never leaves a file behind. A file the user added (`file`) is mailed as
     * well and a copy of it is kept in the chatter.
     *
     * @param  array{partners: array<int, int|string>, subject: ?string, description: ?string, attach_quotation?: bool, file?: ?string}  $data
     * @return array{sent: array<int, string>, failed: array<string, string>}
     */
    public function sendQuotation(Order $record, array $data): array
    {
        $sent = [];

        $failed = [];

        $quotationPdf = null;

        $chatterCopy = null;

        foreach (Partner::whereIn('id', $data['partners'])->get() as $partner) {
            if (empty($partner->email)) {
                $failed[$partner->name] = __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.failure-reasons.no-email-address');

                continue;
            }

            if (($data['attach_quotation'] ?? false) && $quotationPdf === null) {
                $quotationPdf = $this->documents->storeForChatter($record);
            }

            try {
                $message = $this->deliverQuotation($record, $partner, $data, array_values(array_filter([
                    $quotationPdf,
                    $data['file'] ?? null,
                ])));

                $chatterCopy ??= $this->documents->keepForChatter($data['file'] ?? null);

                foreach (array_filter([$quotationPdf, $chatterCopy]) as $path) {
                    $this->documents->attachToMessage($record, $message, $path);
                }

                $sent[] = $partner->name;
            } catch (Exception $exception) {
                $failed[$partner->name] = __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.failure-reasons.service-error', [
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        if ($sent === [] && $quotationPdf !== null) {
            $this->documents->delete($quotationPdf);
        }

        if ($sent !== [] && $record->state === OrderState::DRAFT) {
            $record->state = OrderState::SENT;

            $record->save();
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    /**
     * Mail the quotation to one partner and log the mail in the order's chatter. The files
     * come from the private disk (see QuotationDocument).
     *
     * @param  array<int, string>  $files
     */
    protected function deliverQuotation(Order $record, Partner $partner, array $data, array $files): Message
    {
        $view = 'sales::mails.sale-order-quotation';

        $payload = $this->payload($record, $partner, $data, $record->state->getLabel());

        app(EmailService::class)->send(
            mailClass: SaleOrderQuotation::class,
            view: $view,
            payload: $payload,
            attachments: array_map(fn (string $path): array => [
                'disk' => QuotationDocument::DISK,
                'path' => $path,
                'name' => basename($path),
            ], $files)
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

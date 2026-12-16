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
     * each logged message. A file the user added (`file`, stored by the send dialog in its own
     * folder of the chatter folder) is mailed and linked the same way under the name the user
     * gave it (`file_name`, see QuotationDocument::attachmentName()), so each file is kept
     * once. When no mail goes out both are deleted again, so a send that fails leaves no file
     * behind.
     *
     * @param  array{partners: array<int, int|string>, subject: ?string, description: ?string, attach_quotation?: bool, file?: ?string, file_name?: ?string}  $data
     * @return array{sent: array<int, string>, failed: array<string, string>}
     */
    public function sendQuotation(Order $record, array $data): array
    {
        $sent = [];

        $failed = [];

        $quotationPdf = null;

        $addedFile = $this->documents->keepForChatter($data['file'] ?? null);

        $addedFileName = $addedFile !== null ? QuotationDocument::attachmentName($data['file_name'] ?? null, $addedFile) : null;

        foreach (Partner::whereIn('id', $data['partners'])->get() as $partner) {
            if (empty($partner->email)) {
                $failed[$partner->name] = __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.failure-reasons.no-email-address');

                continue;
            }

            if (($data['attach_quotation'] ?? false) && $quotationPdf === null) {
                $quotationPdf = $this->documents->storeForChatter($record);
            }

            $files = [];

            if ($quotationPdf !== null) {
                $files[$quotationPdf] = basename($quotationPdf);
            }

            if ($addedFile !== null) {
                $files[$addedFile] = $addedFileName;
            }

            try {
                $message = $this->deliverQuotation($record, $partner, $data, $files);

                foreach ($files as $path => $name) {
                    $this->documents->attachToMessage($record, $message, $path, $name);
                }

                $sent[] = $partner->name;
            } catch (Exception $exception) {
                $failed[$partner->name] = __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.failure-reasons.service-error', [
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        if ($sent === []) {
            foreach (array_filter([$quotationPdf, $addedFile]) as $path) {
                $this->documents->delete($path);
            }
        }

        if ($sent !== [] && $record->state === OrderState::DRAFT) {
            $record->state = OrderState::SENT;

            $record->save();
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    /**
     * Mail the quotation to one partner and log the mail in the order's chatter. The files
     * come from the private disk (see QuotationDocument) and are mailed under the given names.
     *
     * @param  array<string, string>  $files  path on the private disk => name in the e-mail
     */
    protected function deliverQuotation(Order $record, Partner $partner, array $data, array $files): Message
    {
        $view = 'sales::mails.sale-order-quotation';

        $payload = $this->payload($record, $partner, $data, $record->state->getLabel());

        app(EmailService::class)->send(
            mailClass: SaleOrderQuotation::class,
            view: $view,
            payload: $payload,
            attachments: array_map(fn (string $path, string $name): array => [
                'disk' => QuotationDocument::DISK,
                'path' => $path,
                'name' => $name,
            ], array_keys($files), $files)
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

<?php

namespace Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Webkul\Sale\Enums\OrderState;
use Webkul\Sale\Facades\SaleOrder;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\Concerns\AuthorizesOrderUpdate;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\Concerns\ChoosesReachableRecipients;
use Webkul\Sale\Models\Order;
use Webkul\Sale\Services\QuotationDocument;

class SendByEmailAction extends Action
{
    use AuthorizesOrderUpdate, ChoosesReachableRecipients;

    public static function getDefaultName(): ?string
    {
        return 'orders.sales.send-by-email';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->color(fn (): string => $this->getRecord()->state === OrderState::DRAFT ? 'primary' : 'gray')
            ->beforeFormFilled(function (Order $record, Action $action) {
                $action->fillForm([
                    'partners'         => static::defaultRecipientIds($record),
                    'attach_quotation' => true,
                    'subject'          => __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.form.defaults.subject', [
                        'partner' => $record->partner->name,
                        'name'    => $record->name,
                    ]),
                    'description' => __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.form.defaults.description', [
                        'partner' => e($record->partner->name),
                        'name'    => e($record->name),
                        'amount'  => e(money((float) $record->amount_total, $record->currency?->name)),
                    ]),
                ]);
            })
            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.title'))
            ->schema(
                function (Schema $schema, Order $record) {
                    return $schema->components([
                        Select::make('partners')
                            ->options(fn (): array => static::reachableRecipientOptions($record))
                            ->rule(static::reachableRecipientRule($record))
                            ->multiple()
                            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.form.fields.partners'))
                            ->searchable()
                            ->preload(),
                        TextInput::make('subject')
                            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.form.fields.subject'))
                            ->hiddenLabel(),
                        RichEditor::make('description')
                            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.form.fields.description'))
                            ->hiddenLabel(),
                        Checkbox::make('attach_quotation')
                            ->label(new HtmlString(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.form.fields.attach-quotation', [
                                'file' => '<span class="bridge-latin" dir="ltr">'.e(app(QuotationDocument::class)->fileName($record)).'</span>',
                            ])))
                            ->helperText(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.form.fields.attach-quotation-help')),
                        FileUpload::make('file')
                            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.form.fields.extra-attachment'))
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'image/gif',
                                'image/bmp',
                                'image/webp',
                                'application/pdf',
                            ])
                            ->downloadable()
                            ->openable()
                            ->disk(QuotationDocument::DISK)
                            ->directory(fn (): string => QuotationDocument::uploadFolder())
                            ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => QuotationDocument::uploadFileName($file))
                            ->storeFileNamesIn('file_name')
                            ->visibility('private')
                            ->preventFilePathTampering(),
                    ]);
                }
            )
            ->modalIcon('heroicon-s-envelope')
            ->modalHeading(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.modal.heading'))
            ->modalSubmitActionLabel(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.modal.submit'))
            ->hidden(fn (Order $record) => in_array($record->state, [OrderState::SALE, OrderState::CANCEL]))
            ->authorizeOrderUpdate()
            ->action(function (Order $record, array $data, Component $livewire) {
                $result = SaleOrder::sendQuotationOrOrderByEmail($record, $data);

                $this->handleEmailResults($result);

                $livewire->refreshFormData(['state']);
            });
    }

    private function handleEmailResults(array $result): void
    {
        $sent = $result['sent'] ?? [];
        $failed = $result['failed'] ?? [];

        $sentCount = count($sent);
        $failedCount = count($failed);
        $totalCount = $sentCount + $failedCount;

        if ($totalCount === 0) {
            Notification::make()
                ->warning()
                ->title(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.no_recipients.title'))
                ->body(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.no_recipients.body'))
                ->send();

            return;
        }

        if ($sentCount > 0 && $failedCount === 0) {
            Notification::make()
                ->success()
                ->title(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.all_success.title'))
                ->body($this->formatSuccessMessage($sent, $sentCount))
                ->send();

            return;
        }

        if ($sentCount === 0 && $failedCount > 0) {
            Notification::make()
                ->danger()
                ->title(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.all_failed.title'))
                ->body($this->formatFailureMessage($failed))
                ->send();

            return;
        }

        if ($sentCount > 0 && $failedCount > 0) {
            Notification::make()
                ->warning()
                ->title(__('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.partial_success.title'))
                ->body($this->formatMixedMessage($sent, $failed, $sentCount, $failedCount))
                ->send();
        }
    }

    private function formatSuccessMessage(array $sent, int $count): string
    {
        $recipients = implode(', ', $sent);

        return __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.all_success.body', [
            'count'      => $count,
            'recipients' => $recipients,
            'plural'     => $count === 1
                ? __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.quotation')
                : __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.quotations'),
        ]);
    }

    private function formatFailureMessage(array $failed): string
    {
        $failedMessages = [];
        foreach ($failed as $partner => $reason) {
            $failedMessages[] = __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.failure_item', [
                'partner' => $partner,
                'reason'  => $reason,
            ]);
        }

        return __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.all_failed.body', [
            'failures' => implode('; ', $failedMessages),
        ]);
    }

    private function formatMixedMessage(array $sent, array $failed, int $sentCount, int $failedCount): string
    {
        $successPart = __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.partial_success.sent_part', [
            'count'      => $sentCount,
            'recipients' => implode(', ', $sent),
        ]);

        $failedMessages = [];
        foreach ($failed as $partner => $reason) {
            $failedMessages[] = __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.failure_item', [
                'partner' => $partner,
                'reason'  => $reason,
            ]);
        }

        $failurePart = __('sales::filament/clusters/orders/resources/quotation/actions/send-by-email.actions.notification.email.partial_success.failed_part', [
            'count'    => $failedCount,
            'failures' => implode('; ', $failedMessages),
        ]);

        return $successPart."\n\n".$failurePart;
    }
}

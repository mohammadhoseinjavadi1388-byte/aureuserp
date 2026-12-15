<?php

namespace Webkul\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Facades\Account as AccountFacade;
use Webkul\Account\Filament\Resources\InvoiceResource\Actions\Concerns\AuthorizesByUpdatePermission;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\Partner;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Support\Traits\PDFHandler;

class PrintAndSendAction extends Action
{
    use AuthorizesByUpdatePermission, PDFHandler;

    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.print-and-send';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->authorizeByUpdatePermission();

        $this
            ->label(__('accounts::filament/resources/invoice/actions/print-and-send.title'))
            ->color('gray')
            ->visible(function (Move $record) {
                return
                    $record->state == MoveState::CANCEL
                    || $record->state == MoveState::POSTED;
            });

        $this->beforeFormFilled(function (Move $record, Action $action): void {
            $action->fillForm([
                'partners'    => [$record->partner_id],
                'subject'     => __('accounts::filament/resources/invoice/actions/print-and-send.email.subject', [
                    'partner' => $record->partner?->name,
                    'name'    => $record->name,
                ]),
                'description' => $this->composeEmailBody($record),
            ]);
        });

        $this->schema(
            function (Schema $schema, Move $record) {
                return $schema->components([
                    Select::make('partners')
                        ->options(fn (): array => static::reachableRecipientOptions($record))
                        ->rule(new ReachableRecord(Partner::class, [$record->partner_id]))
                        ->multiple()
                        ->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.form.partners'))
                        ->searchable()
                        ->preload(),
                    TextInput::make('subject')
                        ->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.form.subject'))
                        ->hiddenLabel(),
                    RichEditor::make('description')
                        ->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.form.description'))
                        ->hiddenLabel(),
                    TextEntry::make('invoice_document')
                        ->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.form.files'))
                        ->state(fn (): string => $this->invoiceFileName($record).'.pdf')
                        ->icon('heroicon-o-paper-clip')
                        ->extraAttributes(['class' => 'bridge-latin']),
                    FileUpload::make('files')
                        ->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.form.files'))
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
                        ->multiple()
                        ->disk('local')
                        ->visibility('private')
                        ->preventFilePathTampering()
                        ->hiddenLabel(),
                ]);
            }
        );

        $this->modalSubmitActionLabel(__('accounts::filament/resources/invoice/actions/print-and-send.modal.action.submit.title'));
        $this->modalIcon('heroicon-m-paper-airplane');
        $this->icon('heroicon-o-envelope');
        $this->action(function (Move $record, array $data): void {
            $invoicePdf = $this->prepareInvoice($record);

            try {
                AccountFacade::printAndSendMove($record, [
                    ...$data,
                    'files' => [$invoicePdf, ...array_values($data['files'] ?? [])],
                ]);
            } finally {
                $this->deleteInvoicePdf($invoicePdf);
            }
        });
        $this->modalSubmitAction(function ($action) {
            $action->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.action.submit.title'));
            $action->icon('heroicon-m-paper-airplane');
        });
    }

    /**
     * Render the invoice PDF to the private disk and return its path. It is made only when
     * the invoice is sent, so opening and closing the dialog leaves no file behind.
     */
    private function prepareInvoice(Move $record): string
    {
        return $this->savePDF(
            view('accounts::invoice/actions/preview.index', compact('record'))->render(),
            $this->invoiceFileName($record),
        );
    }

    /**
     * The invoice file name without its extension, the same one savePDF() gives the file.
     */
    private function invoiceFileName(Move $record): string
    {
        return Str::slug('invoice-'.str_replace('/', '-', (string) $record->name)) ?: 'document';
    }

    /**
     * Delete the rendered invoice PDF and its folder once the mail has been sent: the mail
     * is sent synchronously and nothing else links the file.
     */
    private function deleteInvoicePdf(string $path): void
    {
        $disk = Storage::disk('local');

        $disk->delete($path);

        if ($disk->files(dirname($path)) === [] && $disk->directories(dirname($path)) === []) {
            $disk->deleteDirectory(dirname($path));
        }
    }

    /**
     * The customers a user may e-mail: the contacts the user reaches through the contact
     * ownership scope, plus the invoice's own customer. A user with global record access
     * sees every contact, as before. The submitted ids are checked again by ReachableRecord,
     * because a Livewire request can post any id.
     *
     * @return array<int|string, string>
     */
    protected static function reachableRecipientOptions(Move $record): array
    {
        $ownCustomer = Partner::query()
            ->whereKey($record->partner_id)
            ->pluck('name', 'id');

        $reachable = Partner::query()
            ->ownership()
            ->orderBy('name')
            ->pluck('name', 'id');

        return $ownCustomer->union($reachable)->all();
    }

    /**
     * The e-mail body in the application language, filled with the invoice's own
     * data, the company's bank account when the invoice has one, and the name of
     * the person who sends it.
     */
    private function composeEmailBody(Move $record): string
    {
        $prefix = 'accounts::filament/resources/invoice/actions/print-and-send.email';

        $strong = fn (?string $value): string => '<strong>'.e((string) $value).'</strong>';

        $bankAccount = $record->partnerBank;

        $bank = trim(($bankAccount?->bank?->name ?? '').' '.($bankAccount?->account_number ?? ''));

        $paragraphs = [
            e(__($prefix.'.greeting', ['partner' => $record->partner?->name])),
            __($prefix.'.body', [
                'name'    => $strong($record->name),
                'company' => $strong($record->company?->name),
                'amount'  => $strong(money($record->amount_total, $record->currency?->name)),
            ]),
            $bank !== ''
                ? __($prefix.'.bank', ['name' => $strong($record->name), 'bank' => $strong($bank)])
                : __($prefix.'.reference', ['name' => $strong($record->name)]),
            e(__($prefix.'.questions')),
            '<strong>'.e(__($prefix.'.regards')).'</strong><br>'.e((string) Auth::user()?->name),
        ];

        return collect($paragraphs)
            ->map(fn (string $paragraph): string => '<p>'.$paragraph.'</p>')
            ->implode('');
    }
}

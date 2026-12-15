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
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\Mime\MimeTypes;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Facades\Account as AccountFacade;
use Webkul\Account\Filament\Resources\InvoiceResource\Actions\Concerns\AuthorizesByUpdatePermission;
use Webkul\Account\Filament\Resources\InvoiceResource\Actions\Concerns\NamesDocumentKind;
use Webkul\Account\Http\Controllers\InvoiceDocumentController;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\Partner;
use Webkul\Chatter\Models\Attachment;
use Webkul\Partner\Rules\ReachableRecord;
use Webkul\Support\Traits\PDFHandler;

class PrintAndSendAction extends Action
{
    use AuthorizesByUpdatePermission, NamesDocumentKind, PDFHandler;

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
                        ->disk(InvoiceDocumentController::DISK)
                        ->directory(fn (): string => InvoiceDocumentController::FOLDER.'/'.Str::uuid())
                        ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => $this->uploadFileName($file))
                        ->storeFileNamesIn('file_names')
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
            $uploads = array_values(array_filter($data['files'] ?? [], 'is_string'));

            $files = [$this->prepareInvoice($record), ...$uploads];

            $clientNames = is_array($data['file_names'] ?? null) ? $data['file_names'] : [];

            try {
                AccountFacade::printAndSendMove($record, [
                    ...$data,
                    'files'      => $files,
                    'file_names' => collect($uploads)
                        ->mapWithKeys(fn (string $path): array => [$path => $this->attachmentName($clientNames[$path] ?? null, $path)])
                        ->all(),
                ]);
            } finally {
                $this->deleteUnlinkedFiles($files);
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
     * The document's file name without its extension (its kind and number), the same one
     * savePDF() gives the file and the e-mail attaches it under.
     */
    private function invoiceFileName(Move $record): string
    {
        return static::documentFileName($record);
    }

    /**
     * Delete, with its folder, every file of the send that the logged message does not link:
     * all of them when no e-mail went out or the send failed. The mail is sent synchronously,
     * so nothing else needs them; the files the message links stay in the invoice's chatter.
     *
     * @param  array<int, string>  $paths
     */
    private function deleteUnlinkedFiles(array $paths): void
    {
        $disk = Storage::disk(InvoiceDocumentController::DISK);

        foreach ($paths as $path) {
            if (! is_string($path) || Attachment::query()->withoutGlobalScopes()->where('file_path', $path)->exists()) {
                continue;
            }

            $disk->delete($path);

            $folder = dirname($path);

            if (str_contains($folder, '/') && $disk->files($folder) === [] && $disk->directories($folder) === []) {
                $disk->deleteDirectory($folder);
            }
        }
    }

    /**
     * The name a file the user adds to the e-mail is stored under: the user's own file name,
     * cleaned by cleanFileName(), and the extension of what the file really is. Each file is
     * stored in its own random folder, so two files of the same name never meet. The storage
     * layer refuses invisible characters in a path, so a zero-width non-joiner (common in
     * Persian names) becomes a space here; attachmentName() keeps it in the name people see.
     */
    private function uploadFileName(TemporaryUploadedFile $file): string
    {
        $name = $this->cleanFileName(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), keepZeroWidthNonJoiner: false);

        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, MimeTypes::getDefault()->getExtensions((string) $file->getMimeType()), true)) {
            $extension = $file->guessExtension() ?: 'bin';
        }

        return ($name !== '' ? $name : 'attachment').'.'.$extension;
    }

    /**
     * The name a file the user added is mailed and shown in the chatter under: the file name
     * the user's browser gave (kept by the dialog), cleaned by cleanFileName(), with the
     * extension of the stored file. The browser name is form data the user could change, so
     * it is cleaned again here and never decides the extension. Falls back to the stored name.
     */
    private function attachmentName(mixed $clientName, string $storedPath): string
    {
        $name = is_string($clientName) ? $this->cleanFileName(pathinfo($clientName, PATHINFO_FILENAME), keepZeroWidthNonJoiner: true) : '';

        if ($name === '') {
            return basename($storedPath);
        }

        $extension = pathinfo($storedPath, PATHINFO_EXTENSION);

        return $extension !== '' ? $name.'.'.$extension : $name;
    }

    /**
     * A file name without its extension, with every character that does not belong in a file
     * name, a mail header or a link replaced by a dash, repeated dashes and spaces collapsed,
     * and at most 100 characters.
     */
    private function cleanFileName(string $name, bool $keepZeroWidthNonJoiner): string
    {
        $name = (string) preg_replace('/[^\p{L}\p{M}\p{N}\x{200C} ()_.-]+/u', '-', $name);

        if (! $keepZeroWidthNonJoiner) {
            $name = str_replace("\u{200C}", ' ', $name);
        }

        $ends = '/^[\s._\x{200C}-]+|[\s._\x{200C}-]+$/u';

        $name = (string) preg_replace([$ends, '/-{2,}/', '/\s{2,}/u'], ['', '-', ' '], $name);

        return (string) preg_replace($ends, '', mb_substr($name, 0, 100));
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

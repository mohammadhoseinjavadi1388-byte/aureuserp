<?php

namespace Webkul\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Facades\Account as AccountFacade;
use Webkul\Account\Filament\Resources\InvoiceResource\Actions\Concerns\AuthorizesByUpdatePermission;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\Partner;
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
                'files'       => $this->prepareInvoice($record),
                'partners'    => [$record->partner_id],
                'subject'     => __('accounts::filament/resources/invoice/actions/print-and-send.email.subject', [
                    'partner' => $record->partner?->name,
                    'name'    => $record->name,
                ]),
                'description' => $this->composeEmailBody($record),
            ]);
        });

        $this->schema(
            function (Schema $schema) {
                return $schema->components([
                    Select::make('partners')
                        ->options(Partner::all()->pluck('name', 'id'))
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
                        ->hiddenLabel(),
                ]);
            }
        );

        $this->modalSubmitActionLabel(__('accounts::filament/resources/invoice/actions/print-and-send.modal.action.submit.title'));
        $this->modalIcon('heroicon-m-paper-airplane');
        $this->icon('heroicon-o-envelope');
        $this->action(fn (Move $record, array $data) => AccountFacade::printAndSendMove($record, $data));
        $this->modalSubmitAction(function ($action) {
            $action->label(__('accounts::filament/resources/invoice/actions/print-and-send.modal.action.submit.title'));
            $action->icon('heroicon-m-paper-airplane');
        });
    }

    /**
     * Render the invoice PDF to the private disk and return its path.
     */
    private function prepareInvoice(Move $record): ?string
    {
        return $this->savePDF(
            view('accounts::invoice/actions/preview.index', compact('record'))->render(),
            'invoice-'.str_replace('/', '-', (string) $record->name),
        );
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

<?php

namespace Webkul\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Filament\Resources\InvoiceResource\Actions\Concerns\NamesDocumentKind;
use Webkul\Account\Models\Move;
use Webkul\Support\Traits\PDFHandler;

class PreviewAction extends Action
{
    use NamesDocumentKind, PDFHandler;

    protected string $template = '';

    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.preview';
    }

    public function getTemplate(): string
    {
        return (string) $this->template;
    }

    public function setTemplate(string $template): static
    {
        if (! view()->exists($template)) {
            throw new InvalidArgumentException("The view [{$template}] does not exist.");
        }

        $this->template = $template;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('accounts::filament/resources/invoice/actions/preview.title'))
            ->color('gray')
            ->visible(fn (Move $record) => $record->state == MoveState::POSTED)
            ->icon('heroicon-o-viewfinder-circle')
            ->modalHeading(__('accounts::filament/resources/invoice/actions/preview.modal.title'))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('accounts::filament/resources/invoice/actions/preview.modal.action.close.title'))
            ->modalContent(fn (Move $record) => view($this->getTemplate(), ['record' => $record, 'forScreen' => true]))
            ->modalFooterActions(function (Action $action): array {
                return [
                    $action->getModalCancelAction(),
                    Action::make('print')
                        ->label(__('accounts::filament/resources/invoice/actions/preview.modal.action.print.title'))
                        ->icon('heroicon-o-printer')
                        ->color('primary')
                        ->action(fn (Move $record): StreamedResponse => $this->streamInvoice($record)),
                ];
            });
    }

    /**
     * Send the document's PDF straight to the browser, named after its kind and number.
     * Nothing is written to a public disk, so the document is only reachable by the user
     * who may see it.
     */
    private function streamInvoice(Move $record): StreamedResponse
    {
        $pdf = $this->generatePDF(view($this->getTemplate(), ['record' => $record])->render());

        $fileName = static::documentFileName($record).'.pdf';

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
        }, $fileName, ['Content-Type' => 'application/pdf']);
    }
}

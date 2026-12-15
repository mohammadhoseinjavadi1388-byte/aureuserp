<?php

namespace Webkul\Account\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Webkul\Account\Models\Move;
use Webkul\Chatter\Support\DocumentAccess;
use Webkul\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource;

/**
 * Answers /storage/pdfs/{path}, the link of an invoice or bill PDF.
 *
 * Those PDFs are kept on the private disk, so the public /storage folder does not have them
 * and the request reaches the application. Only accounting entries keep documents in this
 * folder, so a file is served to a signed-in person who may view an accounting entry that has
 * it in its chatter (see DocumentAccess), or to a request with a valid signature, as Laravel
 * serves the private disk. Everyone else gets no file.
 */
class InvoiceDocumentController
{
    public const DISK = 'local';

    public const FOLDER = 'pdfs';

    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $filePath = self::FOLDER.'/'.$path;

        $isSigned = ! $request->boolean('upload') && $request->hasValidRelativeSignature();

        $mayOpen = $isSigned || DocumentAccess::allows(
            $request->user(),
            $filePath,
            [Move::class],
            fn (Model $move): bool => $this->mayView($move),
        );

        if (! $mayOpen) {
            abort($request->user() ? 404 : 403);
        }

        $disk = Storage::disk(self::DISK);

        try {
            abort_unless($disk->exists($filePath), 404);

            return $disk->response($filePath, DocumentAccess::downloadName($filePath, [Move::class]), [
                'Cache-Control'          => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (PathTraversalDetected) {
            abort(404);
        }
    }

    /**
     * Whether the person may view the accounting entry: a page of the accounting or invoicing
     * screens shows it as what it is (a customer invoice, a vendor bill, a credit note, a refund
     * or a journal entry), or it is a customer invoice of a sales order the person may view,
     * which the order's Invoices tab shows read-only to a salesperson (the sales screens' own
     * rule, see the sales plugin's AuthorizesSalesInvoices). A contact's invoice tab does not
     * count on its own.
     */
    protected function mayView(Model $move): bool
    {
        return DocumentAccess::shownInPanel($move)
            || DocumentAccess::shownInPanel(
                $move,
                fn (string $resource): bool => is_a($resource, QuotationInvoiceResource::class, true),
            );
    }
}

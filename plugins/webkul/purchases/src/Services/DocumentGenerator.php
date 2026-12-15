<?php

namespace Webkul\Purchase\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Chatter\Models\Attachment;
use Webkul\Chatter\Models\Message;
use Webkul\Purchase\Models\Order;

/**
 * The request for quotation and purchase order PDFs sent to vendors, kept in the order's
 * chatter.
 *
 * Every file lives on the private `local` disk, in a folder named by a random UUID, so it
 * can neither be opened through the public /storage folder nor guessed. A sent PDF is
 * rendered straight into CHATTER_FOLDER, so the file that is mailed is the one the chatter
 * links, with no second copy: the chatter links it as /storage/purchase-orders/..., and that
 * address is answered by PurchaseDocumentController, which serves the file only to a
 * signed-in person who may view the order.
 */
class DocumentGenerator
{
    public const DISK = 'local';

    public const CHATTER_FOLDER = 'purchase-orders';

    /**
     * Render the request for quotation PDF into a new random folder under the given folder of
     * the private disk and return its path on that disk.
     */
    public function requestForQuotationPdf($record, string $folder = 'pdfs'): string
    {
        return $this->render(
            $this->requestForQuotationFileName($record),
            'purchases::filament.admin.clusters.orders.orders.actions.print-quotation',
            $record,
            $folder,
        );
    }

    /**
     * Render the purchase order PDF into a new random folder under the given folder of the
     * private disk and return its path on that disk.
     */
    public function purchaseOrderPdf($record, string $folder = 'pdfs'): string
    {
        return $this->render(
            $this->purchaseOrderFileName($record),
            'purchases::filament.admin.clusters.orders.orders.actions.print-purchase-order',
            $record,
            $folder,
        );
    }

    /**
     * The file name of the request for quotation PDF, such as request-for-quotation-p00002.pdf.
     */
    public function requestForQuotationFileName($record): string
    {
        return $this->fileName('request-for-quotation-'.str_replace('/', '-', (string) $record->name));
    }

    /**
     * The file name of the purchase order PDF, such as purchase-order-p00002.pdf.
     */
    public function purchaseOrderFileName($record): string
    {
        return $this->fileName('purchase-order-'.str_replace('/', '-', (string) $record->name));
    }

    /**
     * Delete a PDF that was rendered for a send in which no e-mail went out, with its folder.
     * A file a chatter message links is kept.
     */
    public function delete(string $path): void
    {
        if (Attachment::query()->withoutGlobalScopes()->where('file_path', $path)->exists()) {
            return;
        }

        $disk = Storage::disk(self::DISK);

        $disk->delete($path);

        $folder = dirname($path);

        if (str_contains($folder, '/') && $disk->files($folder) === [] && $disk->directories($folder) === []) {
            $disk->deleteDirectory($folder);
        }
    }

    /**
     * Link a sent PDF in the chatter folder to a message of the order. HasChatter::addAttachments()
     * reads its files from the public disk, so the attachment row is written here from the private one.
     */
    public function attachToMessage(Order $record, Message $message, string $path): Attachment
    {
        $disk = Storage::disk(self::DISK);

        return $record->attachments()->create([
            'file_path'          => $path,
            'original_file_name' => basename($path),
            'mime_type'          => $disk->mimeType($path) ?: 'application/octet-stream',
            'file_size'          => $disk->size($path) ?: 0,
            'creator_id'         => Auth::id(),
            'message_id'         => $message->id,
        ]);
    }

    /**
     * A readable, URL-safe PDF file name.
     */
    protected function fileName(string $name): string
    {
        return (Str::slug($name) ?: 'document').'.pdf';
    }

    /**
     * Render the PDF to a new random folder under the given folder of the private disk, so
     * every send carries the order as it is now, and return its path on that disk.
     */
    protected function render(string $fileName, string $view, $record, string $folder): string
    {
        $path = $folder.'/'.Str::uuid().'/'.$fileName;

        Storage::disk(self::DISK)->put($path, Pdf::loadView($view, ['records' => [$record]])->output());

        return $path;
    }
}

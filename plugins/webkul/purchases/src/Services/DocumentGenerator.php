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
 * The request for quotation and purchase order PDFs sent to vendors, and the copy of a sent
 * PDF kept in the order's chatter.
 *
 * Every file lives on the private `local` disk, in a folder named by a random UUID, so it
 * can neither be opened through the public /storage folder nor guessed. A chatter copy sits
 * under CHATTER_FOLDER: the chatter links it as /storage/purchase-orders/..., and that
 * address is answered by PurchaseDocumentController, which serves the file only to a
 * signed-in person who may view the order.
 */
class DocumentGenerator
{
    public const DISK = 'local';

    public const CHATTER_FOLDER = 'purchase-orders';

    public function requestForQuotationPdf($record): string
    {
        return $this->render(
            'request-for-quotation-'.str_replace('/', '-', (string) $record->name),
            'purchases::filament.admin.clusters.orders.orders.actions.print-quotation',
            $record
        );
    }

    public function purchaseOrderPdf($record): string
    {
        return $this->render(
            'purchase-order-'.str_replace('/', '-', (string) $record->name),
            'purchases::filament.admin.clusters.orders.orders.actions.print-purchase-order',
            $record
        );
    }

    /**
     * Copy a sent PDF into the chatter folder of the private disk and return the copy's
     * path, or null when the file is missing.
     */
    public function keepForChatter(?string $path): ?string
    {
        $disk = Storage::disk(self::DISK);

        if (blank($path) || ! $disk->exists($path)) {
            return null;
        }

        $copy = self::CHATTER_FOLDER.'/'.Str::uuid().'/'.basename($path);

        $disk->copy($path, $copy);

        return $copy;
    }

    /**
     * Link a chatter copy to a message of the order. HasChatter::addAttachments() reads its
     * files from the public disk, so the attachment row is written here from the private one.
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
     * Render the PDF to a new random folder on the private disk, so every send carries the
     * order as it is now, and return its path on that disk.
     */
    protected function render(string $name, string $view, $record): string
    {
        $path = 'pdfs/'.Str::uuid().'/'.(Str::slug($name) ?: 'document').'.pdf';

        Storage::disk(self::DISK)->put($path, Pdf::loadView($view, ['records' => [$record]])->output());

        return $path;
    }
}

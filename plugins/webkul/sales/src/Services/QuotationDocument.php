<?php

namespace Webkul\Sale\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Chatter\Models\Attachment;
use Webkul\Chatter\Models\Message;
use Webkul\Sale\Models\Order;

/**
 * The quotation PDF that is sent by e-mail, and the copy of a sent file kept in the
 * order's chatter.
 *
 * Every file lives on the private `local` disk, in a folder named by a random UUID, so it
 * can neither be opened through the public /storage folder nor guessed. A chatter copy sits
 * under CHATTER_FOLDER: the chatter links it as /storage/sales-orders/..., and that address
 * is answered by OrderDocumentController, which serves the file only to a signed-in person
 * who may view the order.
 */
class QuotationDocument
{
    public const DISK = 'local';

    public const CHATTER_FOLDER = 'sales-orders';

    /**
     * Render the quotation PDF to the private disk and return its path on that disk.
     */
    public function store(Order $record): string
    {
        $path = 'pdfs/'.Str::uuid().'/'.$this->fileName($record);

        $pdf = Pdf::loadView('sales::sales.quotation', ['record' => $record, 'isPdf' => true])
            ->setPaper('A4', 'portrait')
            ->setOption('defaultFont', 'Arial');

        Storage::disk(self::DISK)->put($path, $pdf->output());

        return $path;
    }

    /**
     * Copy a sent file into the chatter folder of the private disk and return the copy's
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
     * A readable, URL-safe file name such as quotation-so-00002.pdf.
     */
    protected function fileName(Order $record): string
    {
        return (Str::slug('quotation-'.str_replace('/', '-', (string) $record->name)) ?: 'quotation').'.pdf';
    }
}

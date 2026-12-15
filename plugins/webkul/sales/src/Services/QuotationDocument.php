<?php

namespace Webkul\Sale\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\Mime\MimeTypes;
use Webkul\Chatter\Models\Attachment;
use Webkul\Chatter\Models\Message;
use Webkul\Sale\Models\Order;

/**
 * The quotation PDF that is sent by e-mail, and the files sent with it, kept in the order's
 * chatter.
 *
 * Every file lives on the private `local` disk, in a folder named by a random UUID, so it
 * can neither be opened through the public /storage folder nor guessed. A sent file sits
 * under CHATTER_FOLDER: the chatter links it as /storage/sales-orders/..., and that address
 * is answered by OrderDocumentController, which serves the file only to a signed-in person
 * who may view an order whose chatter links it.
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
        return $this->render($record, 'pdfs');
    }

    /**
     * Render the quotation PDF straight into the chatter folder of the private disk and
     * return its path. Used when a quotation is sent, so the PDF is made only then and the
     * file that is mailed is the one the chatter message links, with no second copy.
     */
    public function storeForChatter(Order $record): string
    {
        return $this->render($record, self::CHATTER_FOLDER);
    }

    /**
     * Delete a file this class rendered or kept and nothing links, such as the PDF or the
     * added file of a send in which no e-mail went out. A file a chatter message links is kept.
     */
    public function delete(string $path): void
    {
        if (Attachment::query()->withoutGlobalScopes()->where('file_path', $path)->exists()) {
            return;
        }

        Storage::disk(self::DISK)->delete($path);

        $this->deleteEmptyFolder(dirname($path));
    }

    /**
     * Delete the random folder that held a file once nothing is left in it. The private disk's
     * root and the top-level folders (pdfs, sales-orders) are kept.
     */
    protected function deleteEmptyFolder(string $folder): void
    {
        $disk = Storage::disk(self::DISK);

        if (! str_contains($folder, '/') || $disk->files($folder) !== [] || $disk->directories($folder) !== []) {
            return;
        }

        $disk->deleteDirectory($folder);
    }

    /**
     * Keep a file sent with a quotation in the chatter folder of the private disk and return
     * its path there, or null when the file is missing. The file is moved, not copied, so no
     * second copy is left behind; a file the send dialog stored in the chatter folder already
     * (see uploadFolder()) stays where it is.
     */
    public function keepForChatter(?string $path): ?string
    {
        $disk = Storage::disk(self::DISK);

        if (blank($path) || ! $disk->exists($path)) {
            return null;
        }

        if (str_starts_with($path, self::CHATTER_FOLDER.'/')) {
            return $path;
        }

        $kept = self::CHATTER_FOLDER.'/'.Str::uuid().'/'.basename($path);

        if (! $disk->move($path, $kept)) {
            return null;
        }

        $this->deleteEmptyFolder(dirname($path));

        return $kept;
    }

    /**
     * A new folder for a file the user adds to a quotation e-mail: its own random folder in the
     * chatter folder, so the file needs no second copy when the e-mail is sent and two files of
     * the same name never meet.
     */
    public static function uploadFolder(): string
    {
        return self::CHATTER_FOLDER.'/'.Str::uuid();
    }

    /**
     * The name a file the user adds to an e-mail is stored under: the user's own file name,
     * cleaned by cleanFileName(), and the extension of what the file really is. The storage
     * layer refuses invisible characters in a path, so a zero-width non-joiner (common in
     * Persian names) becomes a space here; attachmentName() keeps it in the name people see.
     */
    public static function uploadFileName(TemporaryUploadedFile $file): string
    {
        $name = self::cleanFileName(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), keepZeroWidthNonJoiner: false);

        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, MimeTypes::getDefault()->getExtensions((string) $file->getMimeType()), true)) {
            $extension = $file->guessExtension() ?: 'bin';
        }

        return ($name !== '' ? $name : 'attachment').'.'.$extension;
    }

    /**
     * The name a file the user added is mailed and shown in the chatter under: the file name
     * the user's browser gave (kept by the send dialog), cleaned by cleanFileName(), with the
     * extension of the stored file. The browser name is form data the user could change, so
     * it is cleaned again here and never decides the extension. Falls back to the stored name.
     */
    public static function attachmentName(mixed $clientName, string $storedPath): string
    {
        $name = is_string($clientName) ? self::cleanFileName(pathinfo($clientName, PATHINFO_FILENAME), keepZeroWidthNonJoiner: true) : '';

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
    protected static function cleanFileName(string $name, bool $keepZeroWidthNonJoiner): string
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
     * Link a chatter copy to a message of the order, under the given name or the stored file's
     * own name. HasChatter::addAttachments() reads its files from the public disk, so the
     * attachment row is written here from the private one.
     */
    public function attachToMessage(Order $record, Message $message, string $path, ?string $name = null): Attachment
    {
        $disk = Storage::disk(self::DISK);

        return $record->attachments()->create([
            'file_path'          => $path,
            'original_file_name' => $name ?? basename($path),
            'mime_type'          => $disk->mimeType($path) ?: 'application/octet-stream',
            'file_size'          => $disk->size($path) ?: 0,
            'creator_id'         => Auth::id(),
            'message_id'         => $message->id,
        ]);
    }

    /**
     * A readable, URL-safe file name such as quotation-so-00002.pdf.
     */
    public function fileName(Order $record): string
    {
        return (Str::slug('quotation-'.str_replace('/', '-', (string) $record->name)) ?: 'quotation').'.pdf';
    }

    /**
     * Render the quotation PDF into a new random folder under the given folder of the
     * private disk and return its path on that disk.
     */
    protected function render(Order $record, string $folder): string
    {
        $path = $folder.'/'.Str::uuid().'/'.$this->fileName($record);

        $pdf = Pdf::loadView('sales::sales.quotation', ['record' => $record, 'isPdf' => true])
            ->setPaper('A4', 'portrait')
            ->setOption('defaultFont', 'Arial');

        Storage::disk(self::DISK)->put($path, $pdf->output());

        return $path;
    }
}

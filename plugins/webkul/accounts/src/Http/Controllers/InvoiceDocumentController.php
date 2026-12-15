<?php

namespace Webkul\Account\Http\Controllers;

use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use Webkul\Chatter\Models\Attachment;
use Webkul\Security\Models\User;

/**
 * Answers /storage/pdfs/{path}, the link of an invoice or bill PDF.
 *
 * Those PDFs are kept on the private disk, so the public /storage folder does not have them
 * and the request reaches the application. A file is served to a signed-in person who may
 * view a record that has it in its chatter (the ownership scope hides other people's records
 * from a salesperson), or to a request with a valid signature, as Laravel serves the private
 * disk. Everyone else gets no file.
 */
class InvoiceDocumentController
{
    public const DISK = 'local';

    public const FOLDER = 'pdfs';

    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $filePath = self::FOLDER.'/'.$path;

        $isSigned = ! $request->boolean('upload') && $request->hasValidRelativeSignature();

        if (! $isSigned && ! $this->canOpen($request->user(), $filePath)) {
            abort($request->user() ? 404 : 403);
        }

        $disk = Storage::disk(self::DISK);

        try {
            abort_unless($disk->exists($filePath), 404);

            return $disk->response($filePath, basename($filePath), [
                'Cache-Control'          => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (PathTraversalDetected) {
            abort(404);
        }
    }

    /**
     * Whether the person may view a record whose chatter holds this file.
     */
    protected function canOpen(mixed $user, string $filePath): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        $gate = Gate::forUser($user);

        return Attachment::query()
            ->where('file_path', $filePath)
            ->get()
            ->contains(fn (Attachment $attachment): bool => $this->mayView($gate, $attachment));
    }

    /**
     * Whether the record of an attachment may be viewed. A record with a policy asks it. An
     * accounting entry is stored as a plain move, which has none, so it asks the policy of a
     * panel page that shows the entry as what it is (a customer invoice, a vendor bill, a
     * credit note, a refund or a journal entry).
     */
    protected function mayView(GateContract $gate, Attachment $attachment): bool
    {
        try {
            $record = $attachment->messageable;
        } catch (Throwable) {
            return false;
        }

        if (! $record instanceof Model) {
            return false;
        }

        if ($gate->getPolicyFor($record)) {
            return $gate->allows('view', $record);
        }

        $panel = Filament::getPanel('admin', isStrict: false);

        if (! $panel) {
            return false;
        }

        return collect($panel->getResources())
            ->filter(fn (string $resource): bool => is_a($resource::getModel(), $record::class, true))
            ->contains(function (string $resource) use ($gate, $record): bool {
                try {
                    $shownRecord = $resource::getEloquentQuery()->whereKey($record->getKey())->first();
                } catch (Throwable) {
                    return false;
                }

                return $shownRecord !== null && $gate->allows('view', $shownRecord);
            });
    }
}

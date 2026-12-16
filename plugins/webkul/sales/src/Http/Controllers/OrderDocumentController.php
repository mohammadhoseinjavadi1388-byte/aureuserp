<?php

namespace Webkul\Sale\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Webkul\Chatter\Support\DocumentAccess;
use Webkul\Sale\Models\Order;
use Webkul\Sale\Services\QuotationDocument;
use Webkul\Security\Models\User;

/**
 * Answers /storage/sales-orders/{path}, the chatter link of a file sent with a quotation.
 *
 * The file is on the private disk, so the public /storage folder does not have it and the
 * request reaches the application. Only sales orders keep documents in this folder, so it is
 * served to a signed-in person who may view a sales order that has the file in its chatter
 * (the ownership scope hides other people's orders from a salesperson, see DocumentAccess), or
 * to a request with a valid signature, as Laravel serves the private disk.
 */
class OrderDocumentController
{
    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $filePath = QuotationDocument::CHATTER_FOLDER.'/'.$path;

        $mayOpen = $request->hasValidRelativeSignature() || DocumentAccess::allows(
            $request->user(),
            $filePath,
            [Order::class],
            fn (Order $order, User $user): bool => Gate::forUser($user)->allows('view', $order),
        );

        if (! $mayOpen) {
            abort($request->user() ? 404 : 403);
        }

        $disk = Storage::disk(QuotationDocument::DISK);

        try {
            abort_unless($disk->exists($filePath), 404);

            return $disk->response($filePath, DocumentAccess::downloadName($filePath, [Order::class]), [
                'Cache-Control'          => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (PathTraversalDetected) {
            abort(404);
        }
    }
}

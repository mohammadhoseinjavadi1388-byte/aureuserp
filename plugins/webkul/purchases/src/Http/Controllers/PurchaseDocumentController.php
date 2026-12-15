<?php

namespace Webkul\Purchase\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Webkul\Chatter\Models\Attachment;
use Webkul\Purchase\Models\Order;
use Webkul\Purchase\Models\PurchaseOrder;
use Webkul\Purchase\Models\Quotation;
use Webkul\Purchase\Services\DocumentGenerator;
use Webkul\Security\Models\User;

/**
 * Answers /storage/purchase-orders/{path}, the chatter link of a PDF sent to a vendor.
 *
 * The file is on the private disk, so the public /storage folder does not have it and the
 * request reaches the application. It is served to a signed-in person who may view the
 * order as a request for quotation or as a purchase order (the ownership scope hides other
 * people's orders from a person with individual access), or to a request with a valid
 * signature, as Laravel serves the private disk.
 */
class PurchaseDocumentController
{
    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $filePath = DocumentGenerator::CHATTER_FOLDER.'/'.$path;

        if (! $request->hasValidRelativeSignature() && ! $this->canOpen($request->user(), $filePath)) {
            abort($request->user() ? 404 : 403);
        }

        $disk = Storage::disk(DocumentGenerator::DISK);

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
     * Whether the person may view a purchase order whose chatter holds this file.
     */
    protected function canOpen(mixed $user, string $filePath): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        $orderIds = Attachment::query()
            ->where('file_path', $filePath)
            ->where('messageable_type', (new Order)->getMorphClass())
            ->pluck('messageable_id');

        if ($orderIds->isEmpty()) {
            return false;
        }

        foreach ([Quotation::class, PurchaseOrder::class] as $model) {
            $visible = $model::query()
                ->whereKey($orderIds)
                ->get()
                ->contains(fn (Order $order): bool => Gate::forUser($user)->allows('view', $order));

            if ($visible) {
                return true;
            }
        }

        return false;
    }
}

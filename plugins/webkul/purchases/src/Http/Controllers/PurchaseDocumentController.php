<?php

namespace Webkul\Purchase\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Webkul\Chatter\Support\DocumentAccess;
use Webkul\Purchase\Models\Order;
use Webkul\Purchase\Models\PurchaseOrder;
use Webkul\Purchase\Models\Quotation;
use Webkul\Purchase\Services\DocumentGenerator;
use Webkul\Security\Models\User;

/**
 * Answers /storage/purchase-orders/{path}, the chatter link of a PDF sent to a vendor.
 *
 * The file is on the private disk, so the public /storage folder does not have it and the
 * request reaches the application. Only purchase orders keep documents in this folder, so it
 * is served to a signed-in person who may view a purchase order that has the file in its
 * chatter, as a request for quotation or as a purchase order (the ownership scope hides other
 * people's orders from a person with individual access, see DocumentAccess), or to a request
 * with a valid signature, as Laravel serves the private disk.
 */
class PurchaseDocumentController
{
    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $filePath = DocumentGenerator::CHATTER_FOLDER.'/'.$path;

        $mayOpen = $request->hasValidRelativeSignature() || DocumentAccess::allows(
            $request->user(),
            $filePath,
            [Order::class],
            fn (Order $order, User $user): bool => $this->mayView($order, $user),
        );

        if (! $mayOpen) {
            abort($request->user() ? 404 : 403);
        }

        $disk = Storage::disk(DocumentGenerator::DISK);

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

    /**
     * Whether the person may view the order as a request for quotation or as a purchase order,
     * the two screens that show it.
     */
    protected function mayView(Order $order, User $user): bool
    {
        foreach ([Quotation::class, PurchaseOrder::class] as $model) {
            $shownOrder = $model::query()->whereKey($order->getKey())->first();

            if ($shownOrder && Gate::forUser($user)->allows('view', $shownOrder)) {
                return true;
            }
        }

        return false;
    }
}

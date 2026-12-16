<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Quotation PDFs used to be written to the public disk under sales-orders/ with a
     * guessable name, so anyone could download them from /storage/sales-orders/... They are
     * moved to the same path on the private disk: their chatter links keep working for
     * people who may view the order (see OrderDocumentController) and stop working for
     * everyone else.
     */
    public function up(): void
    {
        $public = Storage::disk('public');

        $private = Storage::disk('local');

        foreach ($public->allFiles('sales-orders') as $path) {
            $contents = $public->get($path);

            if ($contents === null) {
                continue;
            }

            if ($private->exists($path) || $private->put($path, $contents)) {
                $public->delete($path);
            }
        }

        if ($public->allFiles('sales-orders') === []) {
            $public->deleteDirectory('sales-orders');
        }
    }

    public function down(): void {}
};

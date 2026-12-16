<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Invoice and bill PDFs used to be written to the public disk under pdfs/ with a
     * guessable name (pdfs/invoice-14-12-2026.pdf), so anyone could download them from
     * /storage/pdfs/... They are moved to the same path on the private disk: a chatter
     * attachment that points at one keeps its link for people who may view its record (see
     * InvoiceDocumentController), and the link stops working for everyone else. A file
     * already moved is skipped, so the migration can run again safely.
     */
    public function up(): void
    {
        $public = Storage::disk('public');

        $private = Storage::disk('local');

        foreach ($public->allFiles('pdfs') as $path) {
            $contents = $public->get($path);

            if ($contents === null) {
                continue;
            }

            if ($private->exists($path) || $private->put($path, $contents)) {
                $public->delete($path);
            }
        }

        if ($public->allFiles('pdfs') === []) {
            $public->deleteDirectory('pdfs');
        }
    }

    public function down(): void {}
};

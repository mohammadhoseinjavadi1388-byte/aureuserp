<?php

use Illuminate\Support\Facades\Route;
use Webkul\Sale\Http\Controllers\OrderDocumentController;
use Webkul\Sale\Services\QuotationDocument;

Route::middleware(['web'])->group(function () {
    Route::get('storage/'.QuotationDocument::CHATTER_FOLDER.'/{path}', OrderDocumentController::class)
        ->where('path', '.*')
        ->name('sales.orders.documents.show');
});

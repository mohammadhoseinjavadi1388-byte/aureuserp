<?php

use Illuminate\Support\Facades\Route;
use Webkul\Purchase\Http\Controllers\PurchaseDocumentController;
use Webkul\Purchase\Livewire\RespondQuotation;
use Webkul\Purchase\Services\DocumentGenerator;

Route::middleware(['web'])->group(function () {
    Route::middleware('signed')
        ->get('purchase/{order}/{action}', RespondQuotation::class)
        ->name('purchases.quotations.respond');

    Route::get('storage/'.DocumentGenerator::CHATTER_FOLDER.'/{path}', PurchaseDocumentController::class)
        ->where('path', '.*')
        ->name('purchases.orders.documents.show');
});

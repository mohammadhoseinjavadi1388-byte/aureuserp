<?php

use Illuminate\Support\Facades\Route;
use Webkul\Account\Http\Controllers\InvoiceDocumentController;

Route::middleware(['web'])->group(function () {
    Route::get('storage/'.InvoiceDocumentController::FOLDER.'/{path}', InvoiceDocumentController::class)
        ->where('path', '.*')
        ->name('accounts.documents.show');
});

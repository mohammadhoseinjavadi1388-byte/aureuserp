<?php

use Illuminate\Support\Facades\Route;
use Webkul\Security\Http\Controllers\API\V1\AuthController;
use Webkul\Support\Http\Middleware\SetLocaleFromAcceptLanguage;

// Authentication routes (public)
Route::prefix('admin/api/v1')->middleware([SetLocaleFromAcceptLanguage::class])->group(function () {
    Route::post('login', [AuthController::class, 'login']);
});

// Protected routes (require authentication)
Route::prefix('admin/api/v1')->middleware(['auth:sanctum', SetLocaleFromAcceptLanguage::class])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
});

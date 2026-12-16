<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::redirect('/admin-login', '/admin/login')
    ->name('login');

/**
 * A page address that matches no route still passes the web middleware, so the not-found page
 * speaks the user's language instead of always the default one. Every method gets the 404 it got
 * before; nothing is changed, so the CSRF check is skipped and a stray POST is not a 419.
 *
 * Only addresses a person navigates to are caught. API paths, anything under storage/ and files
 * by their extension (images, styles, scripts, fonts, text, XML, JSON, and the PHP files scanners
 * ask for) keep the plain 404 without a session, so a missing image never starts or rewrites one.
 */
Route::any('{fallbackPlaceholder}', static fn (): never => abort(404))
    ->where(
        'fallbackPlaceholder',
        '(?!(?:admin/)?api(?:/|$))(?!storage(?:/|$))(?!.*\.(?i:png|jpe?g|gif|svg|webp|ico|css|js|map|woff2?|ttf|txt|xml|json|php)$).*',
    )
    ->fallback()
    ->withoutMiddleware(PreventRequestForgery::class);

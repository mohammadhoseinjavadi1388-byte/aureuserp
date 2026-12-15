<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::redirect('/admin-login', '/admin/login')
    ->name('login');

/**
 * A URL that matches no route still passes the web middleware, so the not-found page speaks
 * the user's language instead of always the default one. Every method gets the 404 it got
 * before; nothing is changed, so the CSRF check is skipped and a stray POST is not a 419.
 * API paths are left out: they keep their JSON 404 and 405 without starting a session.
 */
Route::any('{fallbackPlaceholder}', static fn (): never => abort(404))
    ->where('fallbackPlaceholder', '(?!(admin/)?api(/|$)).*')
    ->fallback()
    ->withoutMiddleware(PreventRequestForgery::class);

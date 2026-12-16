<?php

namespace Webkul\Support\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * For API requests, which carry no session: answers in the first supported language of the
 * Accept-Language header, so display names such as a country's follow the caller («fa» gives «ایران»,
 * «en» gives «Iran»). A region is matched to its language («fa-IR» to «fa»). Without the header, or
 * when it names no supported language, the application's default language stays.
 */
class SetLocaleFromAcceptLanguage
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        static::applyTo($request);

        return $next($request);
    }

    /**
     * Switches the application to the request's preferred supported language. The API exception
     * renderers call it too, because an authentication failure is raised before this middleware runs.
     */
    public static function applyTo(Request $request): void
    {
        $locale = static::preferredLocale($request);

        if ($locale !== null && App::getLocale() !== $locale) {
            App::setLocale($locale);
        }
    }

    protected static function preferredLocale(Request $request): ?string
    {
        if (blank($request->headers->get('Accept-Language'))) {
            return null;
        }

        $supported = array_keys(config('app.supported_locales', []));

        foreach ($request->getLanguages() as $language) {
            foreach ([$language, strtok($language, '_')] as $candidate) {
                if (is_string($candidate) && in_array($candidate, $supported, true)) {
                    return $candidate;
                }
            }
        }

        return null;
    }
}

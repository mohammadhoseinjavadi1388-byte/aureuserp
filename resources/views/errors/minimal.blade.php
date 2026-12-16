{{--
    Laravel's own error pages (403, 404, 419, 429, 500, 503) extend this layout. The vendor copy
    hard-codes lang="en" and has no direction, so a Persian or Arabic page read left to right.
    This copy takes the language and direction from the app locale and uses the Bridge tokens.
--}}
@php
    $locale = app()->getLocale();
    $isRtl = (bool) config("app.supported_locales.{$locale}.rtl", false);
    $homeUrl = rescue(fn (): ?string => filament()->getCurrentOrDefaultPanel()?->getUrl(), null, false) ?? url('/');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('code') · @yield('title')</title>

        @if ($isRtl)
            @include('support::rtl.styles', ['rtlLocales' => [$locale]])
        @endif

        <style>
            :root {
                --bridge-orange: #f9681c;
                --bridge-ink: #27272a;
                --bridge-on-ink: #ffffff;
                --bridge-back: #f2f3f6;
                --bridge-surface: #ffffff;
                --bridge-border: #e4e4e7;
                --bridge-tx: #18181b;
                --bridge-tx-low: #71717a;
                --bridge-radius-control: 0.75rem;
                --bridge-radius-card: 1rem;
                --bridge-press-duration: 100ms;
                color-scheme: light dark;
            }

            @media (prefers-color-scheme: dark) {
                :root {
                    --bridge-ink: #fafafa;
                    --bridge-on-ink: #18181b;
                    --bridge-back: #09090b;
                    --bridge-surface: #18181b;
                    --bridge-border: #2e2e33;
                    --bridge-tx: #fafafa;
                    --bridge-tx-low: #a1a1aa;
                }
            }

            @media (prefers-contrast: more) {
                :root {
                    --bridge-border: #71717a;
                    --bridge-tx-low: var(--bridge-tx);
                }
            }

            *, *::before, *::after {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                min-height: 100vh;
                display: grid;
                place-items: center;
                padding-inline: 1rem;
                background-color: var(--bridge-back);
                color: var(--bridge-tx);
                font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
                font-size: 1rem;
                line-height: 1.6;
            }

            .error-card {
                inline-size: 100%;
                max-inline-size: 28rem;
                padding-block: 2rem;
                padding-inline: 2rem;
                border-radius: var(--bridge-radius-card);
                background-color: var(--bridge-surface);
                box-shadow: 0 0 0 1px var(--bridge-border);
                text-align: start;
            }

            .error-code {
                margin: 0;
                color: var(--bridge-tx-low);
                font-size: 0.875rem;
                font-weight: 600;
                font-variant-numeric: tabular-nums;
            }

            .error-message {
                margin-block: 0.5rem 1.5rem;
                margin-inline: 0;
                font-size: 1.375rem;
                font-weight: 700;
                line-height: 1.4;
            }

            .error-link {
                display: inline-flex;
                align-items: center;
                min-block-size: 2.5rem;
                padding-inline: 1rem;
                border-radius: var(--bridge-radius-control);
                background-color: var(--bridge-ink);
                color: var(--bridge-on-ink);
                font-weight: 600;
                text-decoration: none;
                transition: transform var(--bridge-press-duration) ease-out, opacity 150ms ease-out;
            }

            .error-link:hover {
                opacity: 0.9;
            }

            .error-link:active {
                transform: scale(0.97);
            }

            .error-link:focus-visible {
                outline: 2px solid var(--bridge-orange);
                outline-offset: 2px;
            }

            @media (pointer: coarse) {
                .error-link {
                    min-block-size: 2.75rem;
                }
            }

            @media (prefers-reduced-motion: reduce) {
                .error-link {
                    transition: opacity 150ms ease-out;
                }

                .error-link:active {
                    transform: none;
                    opacity: 0.8;
                }
            }
        </style>
    </head>
    <body>
        <main class="error-card" role="main">
            <p class="error-code">@yield('code')</p>

            <h1 class="error-message">@yield('message')</h1>

            <a class="error-link" href="{{ $homeUrl }}">{{ __('Back to the home page') }}</a>
        </main>
    </body>
</html>

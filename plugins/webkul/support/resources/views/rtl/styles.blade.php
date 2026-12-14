@if (in_array(app()->getLocale(), $rtlLocales))
    @if (app()->getLocale() === 'fa')
        {{--
            Persian fonts are served from this app (public/fonts), so they also work where foreign font CDNs are slow or blocked.
            IRANYekanX is the Bridge typeface. It is licensed, so the file is not shipped: place IRANYekanX-Variable.woff2 in
            public/fonts/iranyekanx to switch it on. Without it the panel uses Vazirmatn. Both show Persian digits for Latin
            digit characters (IRANYekanX FaNum by design, Vazirmatn through its ss01 feature), so stored values stay untouched.
        --}}
        @php
            $hasBridgeTypeface = file_exists(public_path('fonts/iranyekanx/IRANYekanX-Variable.woff2'));
        @endphp

        <link rel="preload" href="{{ asset($hasBridgeTypeface ? 'fonts/iranyekanx/IRANYekanX-Variable.woff2' : 'fonts/vazirmatn/Vazirmatn-Variable.woff2') }}" as="font" type="font/woff2" crossorigin>

        <style>
            @if ($hasBridgeTypeface)
                @font-face {
                    font-family: 'IRANYekanX';
                    src: url('{{ asset('fonts/iranyekanx/IRANYekanX-Variable.woff2') }}') format('woff2');
                    font-weight: 100 900;
                    font-style: normal;
                    font-display: swap;
                }
            @endif

            @font-face {
                font-family: 'Vazirmatn';
                src: url('{{ asset('fonts/vazirmatn/Vazirmatn-Variable.woff2') }}') format('woff2');
                font-weight: 100 900;
                font-style: normal;
                font-display: swap;
            }

            body, .fi-body {
                @if ($hasBridgeTypeface)
                    font-family: 'IRANYekanX', 'Vazirmatn', 'Noto Sans Arabic', Tahoma, sans-serif !important;
                @else
                    font-family: 'Vazirmatn', 'Noto Sans Arabic', Tahoma, sans-serif !important;
                    font-feature-settings: 'ss01';
                @endif
            }

            /*
                Addresses, passwords and codes keep Latin digits. bridge.css has the same rule for the admin and
                customer panels; it is repeated here because a panel without the Bridge stylesheet (the point of
                sale) would otherwise draw them with the Persian-digit font set on the body above.
            */
            [lang='fa'] :is(input[type='email'], input[type='url'], input[type='password'], input[x-bind\:type], input[autocomplete$='password'], .bridge-latin) {
                font-family: 'Vazirmatn', system-ui, sans-serif;
                font-feature-settings: normal;
            }
        </style>
    @else
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">

        <style>
            body, .fi-body {
                font-family: 'Cairo', 'Noto Sans Arabic', sans-serif !important;
            }
        </style>
    @endif

    <style>
        [dir="rtl"] .fi-topbar { direction: rtl; }
        [dir="rtl"] .fi-sidebar { direction: rtl; }
        [dir="rtl"] .fi-main { direction: rtl; }
        [dir="rtl"] .fi-header { direction: rtl; }
        [dir="rtl"] .fi-simple-main { direction: rtl; }

        [dir="rtl"] .fi-fo-field-wrp { text-align: right; }
        [dir="rtl"] .fi-fo-field-wrp label { text-align: right; }
        [dir="rtl"] .fi-input-wrp { direction: rtl; }
        [dir="rtl"] input:not([type="email"]):not([type="url"]):not([type="tel"]),
        [dir="rtl"] textarea {
            text-align: right;
            direction: rtl;
        }
        [dir="rtl"] input[type="email"],
        [dir="rtl"] input[type="url"],
        [dir="rtl"] input[type="tel"] {
            direction: ltr;
            text-align: left;
        }
        /* A revealed password is a text input; it still reads left to right, at the start side of its field. */
        [dir="rtl"] input[autocomplete$="password"]:not([type="email"]):not([type="url"]):not([type="tel"]) {
            direction: ltr;
            text-align: end;
        }

        [dir="rtl"] .fi-btn { flex-direction: row-reverse; }
        [dir="rtl"] .fi-btn > span + svg,
        [dir="rtl"] .fi-btn > svg + span { margin-left: 0; margin-right: 0.5rem; }

        [dir="rtl"] .fi-simple-page { direction: rtl; text-align: right; }
        [dir="rtl"] .fi-simple-header { text-align: center; }
        [dir="rtl"] .fi-simple-main form { direction: rtl; }

        [dir="rtl"] .fi-link { direction: rtl; }
        [dir="rtl"] .fi-ac { direction: rtl; }

        [dir="rtl"] .fi-dropdown-list { text-align: right; }

        [dir="rtl"] .fi-topbar-nav { direction: rtl; }
        [dir="rtl"] nav { direction: rtl; }

        [dir="rtl"] .fi-section { direction: rtl; }
        [dir="rtl"] .fi-section-header { text-align: right; }

        [dir="rtl"] .fi-ta { direction: rtl; }
        [dir="rtl"] .fi-ta-header-cell { text-align: right; }
        [dir="rtl"] .fi-ta-cell { text-align: right; }
    </style>
@endif

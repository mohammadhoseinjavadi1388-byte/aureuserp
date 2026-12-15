@props([
    'company' => null,
])

@php
    $mailLocale = app()->getLocale();
    $mailDirection = config("app.supported_locales.{$mailLocale}.rtl") ? 'rtl' : 'ltr';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $mailLocale) }}" dir="{{ $mailDirection }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        .body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 20px;
        }

        .sender {
            margin-top: 10px;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>

<body class='body' dir="{{ $mailDirection }}">
    <div dir="{{ $mailDirection }}">
        {{ $slot }}

        @if (filled($company))
            <div class="sender">{{ $company }}</div>
        @endif
    </div>
</body>

</html>

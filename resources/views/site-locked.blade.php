@php($logo = \App\Models\Setting::logoUrl())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #fbf6f1; color: #2e1f15; font-family: Montserrat, system-ui, -apple-system, "Segoe UI", sans-serif; }
        main { max-width: 52rem; padding: 3rem 1.5rem; text-align: center; }
        img { max-width: 280px; height: auto; margin-bottom: 2.5rem; }
        h1 { margin: 0 0 1.5rem; font-size: clamp(2.5rem, 8vw, 5rem); line-height: 1.05; font-weight: 800; text-transform: uppercase; letter-spacing: 0.02em; color: #a5522a; }
        p { margin: 0; font-size: clamp(1.25rem, 3.5vw, 2rem); line-height: 1.5; font-weight: 500; white-space: pre-line; }
    </style>
</head>
<body>
    <main>
        @if ($logo)
            <img src="{{ $logo }}" alt="{{ config('app.name') }}">
        @endif
        <h1>{{ \App\Support\SiteLock::HEADING }}</h1>
        <p>{{ $message }}</p>
    </main>
</body>
</html>

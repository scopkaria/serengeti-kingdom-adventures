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
        main { max-width: 34rem; padding: 2.5rem 1.5rem; text-align: center; }
        img { max-width: 260px; height: auto; margin-bottom: 2rem; }
        h1 { margin: 0 0 1rem; font-size: 1.5rem; font-weight: 600; color: #743b19; }
        p { margin: 0; line-height: 1.7; white-space: pre-line; }
    </style>
</head>
<body>
    <main>
        @if ($logo)
            <img src="{{ $logo }}" alt="{{ config('app.name') }}">
        @endif
        <h1>{{ config('app.name') }}</h1>
        <p>{{ $message }}</p>
    </main>
</body>
</html>

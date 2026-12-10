@props([
    'title' => config('app.name'),
    'description' => null,
    'keywords' => null,
    'image' => null,
    'canonical' => null,
    'noindex' => false,
    'type' => 'website',
    'jsonLd' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <x-seo
        :title="$title"
        :description="$description"
        :keywords="$keywords"
        :image="$image"
        :canonical="$canonical"
        :noindex="$noindex"
        :type="$type"
    />

    <x-json-ld :data="\App\Support\Seo::organization()" />
    {!! $jsonLd ?? '' !!}

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('icon-512.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#2a1609">

    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=cormorant-garamond:300,300i,400,400i,500,500i,600,600i,700|montserrat:300,400,500,600,700&display=swap">

    @if (\App\Models\Setting::get('ga4_measurement_id') || \App\Models\Setting::get('gtm_container_id'))
        {{-- Google Consent Mode v2: nothing is stored until the visitor agrees (resources/js/consent.js). --}}
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',wait_for_update:500});</script>
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col">
    {{-- The admin toolbar is fetched by resources/js/admin-bar.js, never cached into the page. --}}
    <script type="application/json" id="admin-bar-context">@json(\App\Support\AdminBar::context(request()))</script>

    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-4">
        {{ __('Skip to content') }}
    </a>

    <x-site-header />

    <main id="main-content" class="flex-1">
        {{ $slot }}
    </main>

    <x-site-footer />

    {{-- At most one popup opens per page view (resources/js/popups.js). --}}
    <x-promotion-popup />

    @if (filter_var(\App\Models\Setting::get('newsletter_popup_enabled', true), FILTER_VALIDATE_BOOL))
        <x-newsletter-popup />
    @endif

    @if (filter_var(\App\Models\Setting::get('consent_enabled', true), FILTER_VALIDATE_BOOL))
        <x-cookie-consent />
    @endif

    @livewireScripts
</body>
</html>

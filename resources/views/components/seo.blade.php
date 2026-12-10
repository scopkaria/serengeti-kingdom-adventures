@props([
    'title' => config('app.name'),
    'description' => null,
    'keywords' => null,
    'image' => null,
    'canonical' => null,
    'noindex' => false,
    'type' => 'website',
])

@php
    $siteName = config('app.name');
    // Append the brand only while the whole title still fits Google's ~60-character limit,
    // so long, keyword-rich titles are never truncated mid-word in search results.
    $fullTitle = str_contains($title, $siteName) || mb_strlen("{$title} | {$siteName}") > 60 ? $title : "{$title} | {$siteName}";
    $canonicalUrl = $canonical ?: url()->current();
    $description = $description ?: 'Tanzania safari operator crafting tailor-made safaris, Kilimanjaro treks, and Zanzibar getaways with deep local expertise.';
    // Google shows about 156 characters; longer descriptions are cut at a word.
    $metaDescription = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($description))), 155, '…', preserveWords: true);
    $socialDescription = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($description))), 200, '…', preserveWords: true);

    $seoTarget = \App\Support\Seo\SeoMeta::target(request());
    $shareImage = \App\Support\Seo\SeoMeta::image($seoTarget, $image);
    $hidden = $noindex || \App\Support\Seo\SeoMeta::isNoindex($seoTarget);
    $article = $seoTarget?->model instanceof \App\Models\BlogPost ? $seoTarget->model : null;
    $type = $article ? 'article' : $type;
@endphp

<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
@if ($keywords)
    <meta name="keywords" content="{{ $keywords }}">
@endif
<link rel="canonical" href="{{ $canonicalUrl }}">
@foreach ($alternates = \App\Support\Locales::alternates() as $locale => $url)
    <link rel="alternate" hreflang="{{ $locale }}" href="{{ $url }}">
@endforeach
@if ($alternates)
    <link rel="alternate" hreflang="x-default" href="{{ $alternates[\App\Support\Locales::default()] }}">
@endif
@if ($hidden)
    <meta name="robots" content="noindex, follow">
@else
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
@endif
@if ($google = \App\Models\Setting::get('google_site_verification'))
    <meta name="google-site-verification" content="{{ $google }}">
@endif
@if ($bing = \App\Models\Setting::get('bing_site_verification'))
    <meta name="msvalidate.01" content="{{ $bing }}">
@endif

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:locale" content="{{ \App\Support\Locales::all()[app()->getLocale()]['og'] ?? 'en_US' }}">
@foreach (\App\Support\Locales::all() as $locale => $details)
    @if ($locale !== app()->getLocale())
        <meta property="og:locale:alternate" content="{{ $details['og'] }}">
    @endif
@endforeach
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $socialDescription }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
@if ($shareImage)
    <meta property="og:image" content="{{ $shareImage['url'] }}">
    @if ($shareImage['width'])
        <meta property="og:image:width" content="{{ $shareImage['width'] }}">
        <meta property="og:image:height" content="{{ $shareImage['height'] }}">
    @endif
    <meta property="og:image:alt" content="{{ $title }}">
@endif
@if ($article)
    @if ($article->published_at)
        <meta property="article:published_time" content="{{ $article->published_at->toIso8601String() }}">
    @endif
    <meta property="article:modified_time" content="{{ $article->updated_at->toIso8601String() }}">
    @if ($article->topic)
        <meta property="article:section" content="{{ $article->topicLabel() }}">
    @endif
@endif

<meta name="twitter:card" content="{{ $shareImage ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $socialDescription }}">
@if ($shareImage)
    <meta name="twitter:image" content="{{ $shareImage['url'] }}">
    <meta name="twitter:image:alt" content="{{ $title }}">
@endif

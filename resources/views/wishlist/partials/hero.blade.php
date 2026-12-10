@php
    $wishlistHero = \App\Support\SiteImages::url('wishlist_hero') ?? \App\Models\Tour::query()
        ->where('is_published', true)
        ->where('type', 'trekking')
        ->whereHas('media', fn ($query) => $query->where('collection_name', 'featured_image'))
        ->orderBy('id')
        ->first()
        ?->getFirstMediaUrl('featured_image', 'hero');
@endphp

<section class="relative isolate overflow-hidden bg-espresso-950">
    @if ($wishlistHero)
        <img src="{{ $wishlistHero }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
    @endif
    <div class="absolute inset-0 bg-gradient-to-b from-espresso-950/40 via-espresso-950/50 to-espresso-950/90"></div>
    <div class="relative mx-auto max-w-3xl px-4 py-20 text-center sm:px-6 lg:py-24">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
            <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
            <span class="mx-2">/</span>
            <span class="text-safari-300">{{ __('Wishlist') }}</span>
        </nav>
        <h1 class="heading-hero mt-5 text-white">{{ $heading }}</h1>
        <p class="mx-auto mt-5 max-w-2xl text-lg leading-relaxed text-white/85">{{ $intro }}</p>
    </div>
</section>

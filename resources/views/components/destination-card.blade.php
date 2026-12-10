@props(['destination'])

@php
    // Destination terms carry no images of their own on the legacy site, so fall
    // back to a photo from one of the tours that actually visits this destination.
    $media = $destination->getFirstMedia('gallery') ?: $destination->tours->first()?->getFirstMedia('featured_image');
    $image = $media?->getUrl('card');
    $alt = \App\Support\Seo::altText($media, $destination->name);
@endphp

<a data-seo-card href="{{ route('destinations.show', $destination->slug) }}" class="group relative block aspect-[4/5] overflow-hidden rounded-2xl bg-gradient-to-br from-safari-800 to-ink-900 shadow-sm">
    @if ($image)
        <img src="{{ $image }}" alt="{{ $alt }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-90 transition duration-300 group-hover:scale-105 group-hover:opacity-100">
    @else
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" class="absolute inset-0 m-auto h-12 w-12 text-safari-400/40">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
        </svg>
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/10 to-transparent"></div>
    <div class="absolute inset-x-0 bottom-0 p-5">
        @if ($destination->country)
            <p class="text-[11px] font-semibold uppercase tracking-wide text-safari-300">{{ $destination->country }}</p>
        @endif
        <h3 class="mt-1 font-display text-lg font-semibold text-white">{{ $destination->name }}</h3>
    </div>
</a>

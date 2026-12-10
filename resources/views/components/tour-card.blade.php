@props(['tour'])

@php
    $routeName = match ($tour->type) {
        'trekking' => 'trekking.show',
        'zanzibar' => 'zanzibar.show',
        default => 'tours.show',
    };
    $media = $tour->getFirstMedia('featured_image');
    $image = $media?->getUrl('card');
    $alt = \App\Support\Seo::altText($media, $tour->name);
@endphp

{{-- The heart sits beside the link (not inside it); its saved state is filled in by resources/js/wishlist.js, so cached pages stay personal-data free. --}}
<div {{ $attributes->class('relative h-full') }} data-wishlist-card="{{ $tour->id }}" data-seo-card>
<x-wishlist-heart :tour="$tour" class="absolute right-4 top-4 z-10" />
@if ($tour->is_new)
    <x-new-badge class="absolute left-4 top-4 z-10 px-3 py-1 shadow-md" />
@endif
<a class="group flex h-full flex-col overflow-hidden bg-white ring-1 ring-safari-100 transition duration-300 hover:shadow-xl" href="{{ route($routeName, $tour->slug) }}">
    <div class="aspect-[4/3] flex-shrink-0 overflow-hidden bg-safari-100">
        @if ($image)
            <img src="{{ $image }}" alt="{{ $alt }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="flex h-full items-center justify-center text-safari-400">{{ __('No image yet') }}</div>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-7">
        <p class="eyebrow min-h-[1rem]">{{ $tour->duration_days ? __(':count Days', ['count' => $tour->duration_days]) : ($tour->rideDistanceLabel() ?? '') }}</p>
        <h3 class="mt-4 line-clamp-2 min-h-[4rem] font-display text-2xl font-normal italic leading-8 text-ink-900 transition group-hover:text-safari-600">
            {{ $tour->name }}
        </h3>
        @if ($tour->relationLoaded('destinations') && $tour->destinations->isNotEmpty())
            <p class="mt-3 line-clamp-1 text-sm font-light text-ink-600">{{ $tour->destinations->pluck('name')->implode(' · ') }}</p>
        @endif
        @if ($tour->priceLabel())
            <p class="mt-3 text-sm text-ink-600">{!! __('From :price per person', ['price' => '<span class="font-semibold text-ink-900">'.e($tour->priceLabel()).'</span>']) !!}</p>
        @endif
        <div class="mt-auto pt-6">
            <span class="inline-flex items-center gap-2 rounded-sm border border-safari-600 px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-safari-700 transition group-hover:bg-safari-600 group-hover:text-white">
                {{ __('View Itinerary') }}
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 transition group-hover:translate-x-0.5">
                    <path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L11.29 6.16a.75.75 0 111.02-1.1l4.5 4.25a.75.75 0 010 1.1l-4.5 4.25a.75.75 0 11-1.02-1.1l3.098-3.09H3.75A.75.75 0 013 10z" clip-rule="evenodd" />
                </svg>
            </span>
        </div>
    </div>
</a>
</div>

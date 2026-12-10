@props(['ride'])

@php
    $media = $ride->getFirstMedia('featured_image');
    $facts = array_filter([$ride->rideDistanceLabel(), $ride->rideTimeLabel(), $ride->rideDifficultyLabel()]);
@endphp

<a {{ $attributes->class('group relative flex h-full flex-col overflow-hidden bg-white ring-1 ring-safari-100 transition duration-300 hover:shadow-xl') }} href="{{ route('cycling.show', $ride->slug) }}" data-seo-card>
    @if ($ride->is_new)
        <x-new-badge class="absolute left-4 top-4 z-10 px-3 py-1 shadow-md" />
    @endif
    <div class="aspect-[4/3] flex-shrink-0 overflow-hidden bg-safari-100">
        @if ($media)
            <img src="{{ $media->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($media, $ride->name) }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @endif
    </div>
    <div class="flex flex-1 flex-col p-7">
        @if ($facts)
            <p class="eyebrow">{{ implode(' · ', $facts) }}</p>
        @endif
        <h3 class="mt-4 font-display text-2xl font-normal italic leading-8 text-ink-900 transition group-hover:text-safari-600">{{ $ride->name }}</h3>
        @if ($ride->destinations->isNotEmpty())
            <p class="mt-3 line-clamp-1 text-sm font-light text-ink-600">{{ $ride->destinations->pluck('name')->implode(' · ') }}</p>
        @endif
        <div class="mt-auto pt-6">
            <span class="inline-flex items-center gap-2 rounded-sm border border-safari-600 px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-safari-700 transition group-hover:bg-safari-600 group-hover:text-white">
                {{ __('See the Route') }}
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 transition group-hover:translate-x-0.5" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L11.29 6.16a.75.75 0 111.02-1.1l4.5 4.25a.75.75 0 010 1.1l-4.5 4.25a.75.75 0 11-1.02-1.1l3.098-3.09H3.75A.75.75 0 013 10z" clip-rule="evenodd" /></svg>
            </span>
        </div>
    </div>
</a>

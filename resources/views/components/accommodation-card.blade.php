@props(['accommodation'])

@php
    $media = $accommodation->getFirstMedia('gallery');
    $image = $media?->getUrl('card');
    $alt = \App\Support\Seo::altText($media, $accommodation->name);
@endphp

<a {{ $attributes->class('group flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-safari-100 transition hover:-translate-y-1 hover:shadow-lg') }} href="{{ route('accommodation.show', $accommodation->slug) }}" data-seo-card>
    <div class="aspect-[4/3] flex-shrink-0 overflow-hidden bg-safari-100">
        @if ($image)
            <img src="{{ $image }}" alt="{{ $alt }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @endif
    </div>
    <div class="flex flex-1 flex-col p-6">
        <p class="eyebrow min-h-[1rem]">{{ $accommodation->destination?->name }}</p>
        <h3 class="mt-3 line-clamp-2 font-display text-xl font-semibold leading-7 text-ink-900 transition group-hover:text-safari-700">
            {{ $accommodation->name }}
        </h3>
        @if ($accommodation->star_rating)
            <p class="mt-1 text-sm tracking-widest text-safari-500" aria-label="{{ __(':count star rating', ['count' => $accommodation->star_rating]) }}">{{ str_repeat('★', $accommodation->star_rating) }}</p>
        @endif
        <div class="mt-auto pt-6">
            <span class="inline-flex items-center gap-2 rounded-sm border border-safari-600 px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-safari-700 transition group-hover:bg-safari-600 group-hover:text-white">
                {{ __('View Lodge') }}
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 transition group-hover:translate-x-0.5">
                    <path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L11.29 6.16a.75.75 0 111.02-1.1l4.5 4.25a.75.75 0 010 1.1l-4.5 4.25a.75.75 0 11-1.02-1.1l3.098-3.09H3.75A.75.75 0 013 10z" clip-rule="evenodd" />
                </svg>
            </span>
        </div>
    </div>
</a>

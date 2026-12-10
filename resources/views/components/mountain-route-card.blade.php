@props(['route', 'mountain'])

@php
    $media = $route->getFirstMedia('hero');
    $image = $media?->getUrl('card');
    $tour = $route->publishedTour();
@endphp

<a data-seo-card href="{{ route('mountains.routes.show', [$mountain->slug, $route->slug]) }}" {{ $attributes->class('group flex h-full flex-col overflow-hidden bg-white ring-1 ring-safari-100 transition duration-300 hover:shadow-xl') }}>
    <div class="relative aspect-[16/10] flex-shrink-0 overflow-hidden bg-safari-100">
        @if ($image)
            <img src="{{ $image }}" alt="{{ \App\Support\Seo::altText($media, $route->name) }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @endif
        @if ($route->daysLabel())
            <span class="absolute left-4 top-4 rounded-sm bg-espresso-950/85 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-white">{{ $route->daysLabel() }}</span>
        @endif
        @if ($tour)
            <span class="absolute right-4 top-4 rounded-sm bg-safari-600 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.12em] text-white">{{ __('We climb this') }}</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-7">
        @if ($route->nickname)
            <p class="label-caps text-safari-600">{{ $route->nickname }}</p>
        @endif
        <h3 class="mt-2 font-display text-2xl font-normal italic leading-8 text-ink-900 transition group-hover:text-safari-600">{{ $route->name }}</h3>
        @if ($route->tagline)
            <p class="mt-3 text-[15px] leading-relaxed text-ink-700">{{ $route->tagline }}</p>
        @endif
        <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-safari-100 pt-5 text-sm">
            @if ($route->distance_km)
                <div><dt class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ink-500">{{ __('Distance') }}</dt><dd class="mt-0.5 font-semibold text-ink-900">{{ $route->distance_km }} km</dd></div>
            @endif
            @if ($route->difficultyLabel())
                <div><dt class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ink-500">{{ __('Difficulty') }}</dt><dd class="mt-0.5 font-semibold text-ink-900"><x-difficulty-meter :level="$route->difficultyLevel()" :label="$route->difficultyLabel()" /></dd></div>
            @endif
            @if ($route->accommodationLabel())
                <div><dt class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ink-500">{{ __('Sleeping') }}</dt><dd class="mt-0.5 font-semibold text-ink-900">{{ $route->accommodationLabel() }}</dd></div>
            @endif
            @if ($route->trafficLabel())
                <div><dt class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ink-500">{{ __('Crowds') }}</dt><dd class="mt-0.5 font-semibold text-ink-900">{{ $route->trafficLabel() }}</dd></div>
            @endif
        </dl>
        <div class="mt-auto pt-6">
            <span class="inline-flex items-center gap-2 rounded-sm border border-safari-600 px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-safari-700 transition group-hover:bg-safari-600 group-hover:text-white">
                {{ __('Route Guide & Map') }} <span aria-hidden="true">&rarr;</span>
            </span>
        </div>
    </div>
</a>

@php
    $heroMedia = $route->getFirstMedia('hero') ?? $mountain->getFirstMedia('hero');
    $faqs = $route->faqs ?? [];
    $highlights = $route->highlights ?? [];
    $considerations = $route->considerations ?? [];
    $days = $route->dayByDay();
    $waypoints = $route->mapWaypoints();
    $profile = $route->altitudeProfile();
    $tourRoute = $tour ? match ($tour->type) {
        'trekking' => 'trekking.show',
        'zanzibar' => 'zanzibar.show',
        default => 'tours.show',
    } : null;

    $facts = array_filter([
        __('Duration') => $route->daysLabel(),
        __('Distance') => $route->distance_km ? __(':km km', ['km' => $route->distance_km]) : null,
        __('Summit') => $route->summit_m ? \App\Support\Altitude::number($route->summit_m).' m' : null,
        __('Sleeping') => $route->accommodationLabel(),
        __('Crowds') => $route->trafficLabel(),
    ]);

    $sections = array_filter([
        'overview' => $route->description ? __('Overview') : null,
        'map' => $route->hasMap() ? __('Route Map') : null,
        'profile' => count($profile) >= 3 ? __('Altitude') : null,
        'itinerary' => $days ? __('Day by Day') : null,
        'faqs' => $faqs ? __('FAQs') : null,
    ]);

    $jsonLd = collect([
        \App\Support\Seo::breadcrumbs([
            ['name' => __('Home'), 'url' => route('home')],
            ['name' => __('Mountains'), 'url' => route('mountains.index')],
            ['name' => $mountain->name, 'url' => route('mountains.show', $mountain->slug)],
            ['name' => $route->name, 'url' => $route->seoCanonicalUrl()],
        ]),
        array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'TouristTrip',
            'name' => $route->name.', '.$mountain->name,
            'description' => $route->seoDescription(),
            'url' => $route->seoCanonicalUrl(),
            'image' => $heroMedia?->getUrl('hero'),
            'touristType' => 'Trekking',
            'itinerary' => $days ? [
                '@type' => 'ItemList',
                'numberOfItems' => count($days),
                'itemListElement' => collect($days)->values()->map(fn (array $day, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $day['title'] ?? '',
                ])->all(),
            ] : null,
            'offers' => $tour?->price_from ? [
                '@type' => 'Offer',
                'price' => (float) $tour->price_from,
                'priceCurrency' => 'USD',
                'url' => route($tourRoute, $tour->slug),
            ] : null,
        ]),
        \App\Support\Seo::faqPage($faqs),
    ])->filter()->map(fn (array $data) => view('components.json-ld', ['data' => $data])->render())->implode("\n");
@endphp

<x-layout
    :title="$route->seoTitle()"
    :description="$route->seoDescription()"
    :canonical="$route->seoCanonicalUrl()"
    :noindex="$route->noindex"
    :image="$heroMedia?->getUrl('card')"
    :jsonLd="$jsonLd"
>
    {{-- Hero --}}
    <section class="relative isolate flex min-h-[64vh] items-end overflow-hidden bg-espresso-950">
        @if ($heroMedia)
            <img src="{{ $heroMedia->getUrl('hero') }}" alt="{{ \App\Support\Seo::altText($heroMedia, $route->name) }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/50 to-espresso-950/10"></div>

        <div class="relative mx-auto w-full max-w-7xl px-4 pb-14 pt-28 sm:px-6 lg:px-8">
            <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                <span class="mx-2">/</span>
                <a href="{{ route('mountains.index') }}" class="hover:text-white">{{ __('Mountains') }}</a>
                <span class="mx-2">/</span>
                <a href="{{ route('mountains.show', $mountain->slug) }}" class="hover:text-white">{{ $mountain->name }}</a>
                <span class="mx-2">/</span>
                <span class="text-safari-300">{{ $route->name }}</span>
            </nav>
            <p class="mt-6 text-xs font-semibold uppercase tracking-[0.18em] text-safari-300">{{ $route->nickname ?: $mountain->name }}</p>
            <h1 class="heading-hero mt-3 max-w-4xl text-white">{{ $route->name }}</h1>
            @if ($route->tagline)
                <p class="mt-5 max-w-2xl text-lg leading-relaxed text-white/85 sm:text-xl">{{ $route->tagline }}</p>
            @endif
            <div class="mt-8 flex flex-wrap gap-4">
                @if ($tour)
                    <a href="{{ route($tourRoute, $tour->slug) }}" class="btn-solid">{{ __('See Our :days-Day Climb', ['days' => collect($days)->count() ?: $route->max_days]) }}</a>
                @else
                    <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Plan This Climb') }}</a>
                @endif
                @if ($route->hasMap())
                    <a href="#map" class="btn-outline-light">{{ __('View Route Map') }}</a>
                @endif
            </div>
            <x-photo-credit :media="$heroMedia" class="mt-8" />
        </div>
    </section>

    {{-- At a glance --}}
    <section class="border-b border-safari-100 bg-safari-50">
        <dl class="mx-auto grid max-w-7xl grid-cols-2 gap-x-6 gap-y-6 px-4 py-8 sm:grid-cols-3 sm:px-6 lg:grid-cols-6 lg:px-8">
            @foreach ($facts as $factLabel => $factValue)
                <div>
                    <dt class="label-caps text-safari-700">{{ $factLabel }}</dt>
                    <dd class="mt-1.5 font-display text-xl font-semibold text-ink-900">{{ $factValue }}</dd>
                </div>
            @endforeach
            @if ($route->difficultyLabel())
                <div>
                    <dt class="label-caps text-safari-700">{{ __('Difficulty') }}</dt>
                    <dd class="mt-1.5 font-display text-xl font-semibold text-ink-900"><x-difficulty-meter :level="$route->difficultyLevel()" :label="$route->difficultyLabel()" /></dd>
                </div>
            @endif
        </dl>
    </section>

    <div class="bg-white">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-12 lg:px-8 lg:py-20">
            <div class="min-w-0 lg:col-span-8">
                {{-- Overview --}}
                @if ($route->summary)
                    <p id="overview" class="scroll-mt-28 font-display text-2xl font-light italic leading-relaxed text-ink-900">{{ $route->summary }}</p>
                @endif
                @if ($route->description)
                    <div class="prose-content destination-prose mt-8">{!! $route->description !!}</div>
                @endif

                {{-- Why choose it / good to know --}}
                @if ($highlights || $considerations)
                    <div class="mt-12 grid gap-6 sm:grid-cols-2">
                        @if ($highlights)
                            <div class="bg-safari-50 p-7">
                                <h2 class="font-display text-xl font-semibold text-ink-900">{{ __('Why Choose This Route') }}</h2>
                                <ul class="mt-4 space-y-3 text-[15px] leading-relaxed text-ink-800">
                                    @foreach ($highlights as $item)
                                        <li class="flex gap-3"><x-check-icon class="mt-1 h-4 w-4 flex-shrink-0 text-safari-600" /><span>{{ $item }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($considerations)
                            <div class="p-7 ring-1 ring-safari-100">
                                <h2 class="font-display text-xl font-semibold text-ink-900">{{ __('Good to Know') }}</h2>
                                <ul class="mt-4 space-y-3 text-[15px] leading-relaxed text-ink-800">
                                    @foreach ($considerations as $item)
                                        <li class="flex gap-3"><span class="mt-2 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-safari-500"></span><span>{{ $item }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Route map --}}
                @if ($route->hasMap())
                    <section id="map" class="mt-16 scroll-mt-28" data-mountain-map-scope>
                        <p class="label-caps text-safari-600">{{ __('Route Map') }}</p>
                        <h2 class="mt-3 font-display text-3xl font-semibold text-ink-900">{{ __('Map of the :route', ['route' => $route->name]) }}</h2>
                        <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ __('The trail as it runs on the ground, with every gate, camp and high point. Press a place in the list to find it on the map.') }}</p>

                        <x-mountain-map class="mt-8" mode="route" :label="__('Map of the :route', ['route' => $route->name])" :routes="[[
                            'name' => $route->name,
                            'url' => $route->seoCanonicalUrl(),
                            'track' => ['ascent' => $route->track['ascent'] ?? [], 'descent' => $route->track['descent'] ?? []],
                            'waypoints' => $waypoints,
                        ]]" />

                        @if ($waypoints)
                            <ol class="mt-8 grid gap-x-8 gap-y-1 sm:grid-cols-2">
                                @foreach ($waypoints as $index => $point)
                                    <li>
                                        <button type="button" data-waypoint="{{ $index }}" class="group flex w-full items-center gap-3 border-b border-safari-100 py-2.5 text-left transition hover:border-safari-400">
                                            <span @class([
                                                'flex h-7 w-7 flex-shrink-0 items-center justify-center text-[11px] font-bold text-white',
                                                'rounded-full bg-[#b8432f]' => $point['kind'] === 'summit',
                                                'rounded-sm bg-safari-600' => $point['kind'] === 'gate',
                                                'rounded-full bg-ink-500' => $point['kind'] === 'landmark',
                                                'rounded-full bg-espresso-950' => in_array($point['kind'], ['camp', 'hut'], true),
                                            ])>{!! $point['kind'] === 'summit' ? '&#9650;' : $index + 1 !!}</span>
                                            <span class="min-w-0 flex-1 truncate text-[15px] font-semibold text-ink-900 group-hover:text-safari-700">{{ $point['name'] }}</span>
                                            @if ($point['altitude'])
                                                <span class="flex-shrink-0 text-sm tabular-nums text-ink-600">{{ \App\Support\Altitude::number($point['altitude']) }} m</span>
                                            @endif
                                        </button>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </section>
                @endif

                {{-- Altitude profile --}}
                @if (count($profile) >= 3)
                    <section id="profile" class="mt-16 scroll-mt-28">
                        <p class="label-caps text-safari-600">{{ __('Altitude') }}</p>
                        <h2 class="mt-3 font-display text-3xl font-semibold text-ink-900">{{ __('Altitude Profile') }}</h2>
                        <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ __('How high you climb, and where you sleep. Dips in the line are "walk high, sleep low" days, which help your body adjust.') }}</p>
                        <x-altitude-profile class="mt-8" :points="$profile" />
                    </section>
                @endif

                {{-- Day by day --}}
                @if ($days)
                    <section id="itinerary" class="mt-16 scroll-mt-28">
                        <p class="label-caps text-safari-600">{{ __('Day by Day') }}</p>
                        <h2 class="mt-3 font-display text-3xl font-semibold text-ink-900">{{ __(':route Itinerary', ['route' => $route->name]) }}</h2>
                        @if ($tour)
                            <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ __('This is the plan we follow on our :tour.', ['tour' => $tour->name]) }}</p>
                        @endif
                        <div x-data="{ open: 0 }" class="mt-8 divide-y divide-safari-100 border-y border-safari-100">
                            @foreach ($days as $index => $day)
                                <div>
                                    <button type="button" @click="open = (open === {{ $index }}) ? null : {{ $index }}" class="flex w-full items-center gap-5 py-5 text-left" :aria-expanded="open === {{ $index }}">
                                        <span class="flex h-11 w-11 flex-shrink-0 flex-col items-center justify-center bg-espresso-950 text-white">
                                            <span class="text-[9px] font-semibold uppercase tracking-[0.1em] text-safari-300">{{ __('Day') }}</span>
                                            <span class="font-display text-base font-semibold leading-none">{{ $day['day'] ?? $index + 1 }}</span>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-display text-lg font-semibold text-ink-900">{{ $day['title'] ?? '' }}</span>
                                            <span class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs font-semibold uppercase tracking-[0.08em] text-safari-700">
                                                @if (! empty($day['altitude']))<span>{{ $day['altitude'] }}</span>@endif
                                                @if (! empty($day['distance']))<span>{{ $day['distance'] }}</span>@endif
                                                @if (! empty($day['hours']))<span>{{ __(':hours hrs hiking', ['hours' => $day['hours']]) }}</span>@endif
                                            </span>
                                        </span>
                                        <span x-text="open === {{ $index }} ? '−' : '+'" class="flex-shrink-0 text-xl text-safari-600"></span>
                                    </button>
                                    <div x-show="open === {{ $index }}" x-collapse @if ($index !== 0) x-cloak @endif class="pb-6 pl-16">
                                        <div class="prose-content text-[15px]">{!! $day['description'] ?? '' !!}</div>
                                        @if (! empty($day['camp']))
                                            <p class="mt-3 text-sm text-ink-600">{{ __('Overnight') }}: <span class="font-semibold text-ink-900">{{ $day['camp'] }}</span></p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- FAQs --}}
                @if ($faqs)
                    <section id="faqs" class="mt-16 scroll-mt-28">
                        <p class="label-caps text-safari-600">{{ __('Good to Know') }}</p>
                        <h2 class="mt-3 font-display text-3xl font-semibold text-ink-900">{{ __(':route: Frequently Asked Questions', ['route' => $route->name]) }}</h2>
                        <div class="mt-8 space-y-3">
                            @foreach ($faqs as $faq)
                                <details class="group bg-safari-50 px-6 py-5 open:ring-1 open:ring-safari-200">
                                    <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-display text-lg font-semibold text-ink-900 [&::-webkit-details-marker]:hidden">
                                        {{ $faq['question'] ?? '' }}
                                        <span class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-white text-lg text-safari-700 transition group-open:rotate-45">+</span>
                                    </summary>
                                    <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ $faq['answer'] ?? '' }}</p>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            {{-- Sidebar --}}
            <aside class="lg:col-span-4">
                <div class="space-y-6 lg:sticky lg:top-32">
                    @if ($tour)
                        @php $tourMedia = $route->getFirstMedia('hero') ?? $tour->getFirstMedia('featured_image'); @endphp
                        <div class="overflow-hidden bg-espresso-950 text-white">
                            @if ($tourMedia)
                                <img src="{{ $tourMedia->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($tourMedia, $tour->name) }}" loading="lazy" class="aspect-[16/9] w-full object-cover">
                            @endif
                            <div class="p-7">
                                <p class="label-caps text-safari-300">{{ __('Our Climb on This Route') }}</p>
                                <p class="mt-3 font-display text-2xl font-normal italic leading-snug">{{ $tour->name }}</p>
                                @if ($tour->priceLabel())
                                    <p class="mt-4 text-sm text-white/70">{{ __('Price per person') }}</p>
                                    <p class="font-display text-2xl font-semibold">{{ $tour->priceLabel() }}</p>
                                @endif
                                <a href="{{ route($tourRoute, $tour->slug) }}" class="btn-solid mt-6 w-full">{{ __('View This Climb') }}</a>
                                <a href="{{ route('plan-safari') }}?tour_id={{ $tour->id }}" class="btn-outline-light mt-3 w-full">{{ __('Request a Quote') }}</a>
                            </div>
                        </div>
                    @else
                        <div class="bg-espresso-950 p-7 text-white">
                            <p class="label-caps text-safari-300">{{ __('Climb This Route') }}</p>
                            <p class="mt-3 font-display text-2xl font-normal italic leading-snug">{{ __('Tailored to your dates, fitness and pace') }}</p>
                            <p class="mt-3 text-sm leading-relaxed text-white/75">{{ __('Tell us when you want to climb and we will plan it for you, on its own or with a safari.') }}</p>
                            <a href="{{ route('plan-safari') }}" class="btn-solid mt-6 w-full">{{ __('Plan This Climb') }}</a>
                        </div>
                    @endif

                    <div class="p-7 ring-1 ring-safari-100">
                        <p class="label-caps text-safari-600">{{ __('Route Facts') }}</p>
                        <dl class="mt-4 space-y-4 text-sm">
                            @foreach (array_filter([
                                __('Starts at') => $route->start_point,
                                __('Finishes at') => $route->end_point,
                                __('Best for') => $route->best_for,
                                __('Best time') => $mountain->best_time,
                            ]) as $term => $value)
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.1em] text-ink-500">{{ $term }}</dt>
                                    <dd class="mt-1 leading-relaxed text-ink-900">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    @if (count($sections) > 2)
                        <nav aria-label="{{ __('On this page') }}" class="hidden p-7 ring-1 ring-safari-100 lg:block">
                            <p class="label-caps text-safari-600">{{ __('On this page') }}</p>
                            <ul class="mt-3 space-y-2 text-sm">
                                @foreach ($sections as $anchor => $sectionLabel)
                                    <li><a href="#{{ $anchor }}" class="text-ink-800 hover:text-safari-700">{{ $sectionLabel }}</a></li>
                                @endforeach
                            </ul>
                        </nav>
                    @endif
                </div>
            </aside>
        </div>
    </div>

    {{-- Other routes --}}
    @if ($otherRoutes->isNotEmpty())
        <section class="section-pad bg-safari-50">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="label-caps text-safari-600">{{ __('Compare') }}</p>
                        <h2 data-seo-ignore class="heading-lg mt-3 text-ink-900">{{ __('Other Routes up :mountain', ['mountain' => $mountain->name]) }}</h2>
                    </div>
                    <a href="{{ route('mountains.show', $mountain->slug) }}#compare" class="text-xs font-semibold uppercase tracking-[0.14em] text-safari-700 hover:text-safari-800">{{ __('Compare all routes') }} <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($otherRoutes->take(3) as $other)
                        <x-mountain-route-card :route="$other" :mountain="$mountain" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta-banner title="{{ __('Ready to Climb :mountain?', ['mountain' => $mountain->name]) }}">
        {{ __('Tell us your dates, your fitness and what you want to see. We will recommend the mountain and route that give you the best chance of a great climb.') }}
    </x-cta-banner>
</x-layout>

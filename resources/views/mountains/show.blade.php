@php
    $heroMedia = $mountain->getFirstMedia('hero');
    $gallery = $mountain->getMedia('gallery');
    $keyFacts = $mountain->key_facts ?? [];
    $faqs = $mountain->faqs ?? [];
    $tours = $routes->map(fn ($route) => $route->publishedTour())->filter()->unique('id')->values();

    $mappedRoutes = $routes->filter(fn ($route) => $route->hasMap())->values();
    $routeColour = fn (int $position) => \App\Models\MountainRoute::MAP_COLOURS[$position % count(\App\Models\MountainRoute::MAP_COLOURS)];

    $mapRoutes = $mappedRoutes
        ->map(fn ($route, $position) => [
            'name' => $route->name,
            'url' => route('mountains.routes.show', [$mountain->slug, $route->slug]),
            'note' => collect([$route->daysLabel(), $route->distance_km ? $route->distance_km.' km' : null])->filter()->implode(' · '),
            'colour' => $routeColour($position),
            'track' => ['ascent' => $route->track['ascent'] ?? [], 'descent' => []],
            'waypoints' => $route->mapWaypoints(),
        ])
        ->all();

    // Every gate, camp and high point with its height in metres and feet, like the signboards on the mountain.
    $heights = $mappedRoutes->count() > 1 ? \App\Models\MountainRoute::heightsOnTheMountain($mappedRoutes) : [];
    $kindLabels = ['gate' => __('Gate'), 'camp' => __('Camp'), 'hut' => __('Hut'), 'landmark' => __('High point'), 'summit' => __('Summit')];

    $sections = array_filter([
        'overview' => $mountain->description ? __('Overview') : null,
        'routes' => $routes->isNotEmpty() ? trans_choice('{1} The Route|[2,*] Routes', $routes->count()) : null,
        'compare' => $routes->count() > 1 ? __('Compare Routes') : null,
        'map' => $mapRoutes ? __('Map') : null,
        'packages' => $tours->isNotEmpty() ? __('Our Climbs') : null,
        'faqs' => $faqs ? __('FAQs') : null,
    ]);

    $jsonLd = collect([
        \App\Support\Seo::breadcrumbs([
            ['name' => __('Home'), 'url' => route('home')],
            ['name' => __('Mountains'), 'url' => route('mountains.index')],
            ['name' => $mountain->name, 'url' => $mountain->seoCanonicalUrl()],
        ]),
        array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Mountain',
            'name' => $mountain->name,
            'description' => $mountain->seoDescription(),
            'url' => $mountain->seoCanonicalUrl(),
            'image' => $heroMedia?->getUrl('hero'),
            'geo' => $mountain->hasCoordinates() ? array_filter([
                '@type' => 'GeoCoordinates',
                'latitude' => $mountain->latitude,
                'longitude' => $mountain->longitude,
                'elevation' => $mountain->elevation_m,
            ]) : null,
            'containedInPlace' => ['@type' => 'Country', 'name' => 'Tanzania'],
        ]),
        \App\Support\Seo::faqPage($faqs),
    ])->filter()->map(fn (array $data) => view('components.json-ld', ['data' => $data])->render())->implode("\n");
@endphp

<x-layout
    :title="$mountain->seoTitle()"
    :description="$mountain->seoDescription()"
    :canonical="$mountain->seoCanonicalUrl()"
    :noindex="$mountain->noindex"
    :image="$heroMedia?->getUrl('card')"
    :jsonLd="$jsonLd"
>
    {{-- Hero --}}
    <section class="relative isolate flex min-h-[72vh] items-end overflow-hidden bg-espresso-950">
        @if ($heroMedia)
            <img src="{{ $heroMedia->getUrl('hero') }}" alt="{{ \App\Support\Seo::altText($heroMedia, $mountain->name) }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/45 to-espresso-950/10"></div>

        <div class="relative mx-auto w-full max-w-7xl px-4 pb-16 pt-28 sm:px-6 lg:px-8">
            <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                <span class="mx-2">/</span>
                <a href="{{ route('mountains.index') }}" class="hover:text-white">{{ __('Mountains') }}</a>
                <span class="mx-2">/</span>
                <span class="text-safari-300">{{ $mountain->name }}</span>
            </nav>

            <div class="mt-6 flex flex-wrap items-end gap-x-8 gap-y-4">
                <h1 class="heading-hero max-w-3xl text-white">{{ $mountain->name }}</h1>
                @if ($mountain->elevation_m)
                    <p class="mb-2 border-l-2 border-safari-400 pl-4 text-white">
                        <span class="block font-display text-3xl font-light leading-none sm:text-4xl">{{ \App\Support\Altitude::number($mountain->elevation_m) }} m</span>
                        <span class="mt-1 block text-xs font-semibold uppercase tracking-[0.16em] text-safari-300">{{ \App\Support\Altitude::number(\App\Support\Altitude::feet($mountain->elevation_m)) }} ft</span>
                    </p>
                @endif
            </div>
            @if ($mountain->tagline)
                <p class="mt-5 max-w-2xl text-lg leading-relaxed text-white/85 sm:text-xl">{{ $mountain->tagline }}</p>
            @endif
            <div class="mt-8 flex flex-wrap gap-4">
                @if ($routes->isNotEmpty())
                    <a href="#routes" class="btn-solid">{{ trans_choice('{1} See the Route|[2,*] See the :count Routes', $routes->count(), ['count' => $routes->count()]) }}</a>
                @endif
                <a href="{{ route('plan-safari') }}" class="btn-outline-light">{{ __('Plan This Climb') }}</a>
            </div>
            <x-photo-credit :media="$heroMedia" class="mt-8" />
        </div>
    </section>

    {{-- Key facts --}}
    @if ($keyFacts)
        <section class="border-b border-safari-100 bg-safari-50">
            <dl class="mx-auto grid max-w-7xl grid-cols-2 gap-x-6 gap-y-6 px-4 py-8 sm:px-6 md:grid-cols-3 lg:grid-cols-5 lg:px-8">
                @foreach ($keyFacts as $fact)
                    <div>
                        <dt class="label-caps text-safari-700">{{ $fact['label'] ?? '' }}</dt>
                        <dd class="mt-1.5 text-[15px] leading-snug text-ink-900">{{ $fact['value'] ?? '' }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- In-page navigation --}}
    @if (count($sections) > 2)
        <nav aria-label="{{ __('On this page') }}" class="border-b border-safari-100 bg-white">
            <div class="mx-auto flex max-w-7xl gap-6 overflow-x-auto px-4 text-xs font-semibold uppercase tracking-[0.14em] sm:px-6 lg:px-8 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach ($sections as $anchor => $sectionLabel)
                    <a href="#{{ $anchor }}" class="flex-shrink-0 border-b-2 border-transparent py-4 text-ink-700 transition hover:border-safari-600 hover:text-safari-700">{{ $sectionLabel }}</a>
                @endforeach
            </div>
        </nav>
    @endif

    {{-- Overview --}}
    @if ($mountain->description)
        <section id="overview" class="scroll-mt-28 bg-white py-16 lg:py-20">
            <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
                <div class="lg:col-span-8">
                    <p class="label-caps text-safari-600">{{ __('About the Mountain') }}</p>
                    <div class="prose-content destination-prose mt-5">{!! $mountain->description !!}</div>
                </div>
                <aside class="lg:col-span-4">
                    <div class="space-y-6 lg:sticky lg:top-32">
                        <div class="bg-espresso-950 p-7 text-white">
                            <p class="label-caps text-safari-300">{{ __('Climb :mountain', ['mountain' => $mountain->name]) }}</p>
                            <p class="mt-3 font-display text-2xl font-normal italic leading-snug">{{ __('Tailored to your dates, fitness and pace') }}</p>
                            <dl class="mt-5 space-y-3 border-t border-white/15 pt-5 text-sm">
                                @if ($mountain->elevationLabel())
                                    <div class="flex justify-between gap-4"><dt class="text-white/60">{{ __('Height') }}</dt><dd class="text-right font-semibold">{{ $mountain->elevationLabel() }}</dd></div>
                                @endif
                                @if ($mountain->location)
                                    <div class="flex justify-between gap-4"><dt class="text-white/60">{{ __('Where') }}</dt><dd class="text-right font-semibold">{{ $mountain->location }}</dd></div>
                                @endif
                                @if ($mountain->best_time)
                                    <div class="flex justify-between gap-4"><dt class="text-white/60">{{ __('Best time') }}</dt><dd class="text-right font-semibold">{{ $mountain->best_time }}</dd></div>
                                @endif
                            </dl>
                            <a href="{{ route('plan-safari') }}" class="btn-solid mt-6 w-full">{{ __('Plan This Climb') }}</a>
                        </div>
                        @if ($gallery->isNotEmpty())
                            <div class="grid grid-cols-2 gap-3">
                                @foreach ($gallery->take(2) as $photo)
                                    <figure class="relative overflow-hidden {{ $gallery->count() === 1 ? 'col-span-2' : '' }}">
                                        <img src="{{ $photo->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($photo, $mountain->name) }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                                        <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-espresso-950/80 to-transparent px-2 pb-1.5 pt-5"><x-photo-credit :media="$photo" /></figcaption>
                                    </figure>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </aside>
            </div>
        </section>
    @endif

    {{-- Routes --}}
    @if ($routes->isNotEmpty())
        <section id="routes" class="section-pad scroll-mt-28 bg-safari-50">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="label-caps text-safari-600">{{ trans_choice('{1} The Route|[2,*] Choose Your Route', $routes->count()) }}</p>
                    <h2 class="heading-lg mt-3 text-ink-900">{{ trans_choice('{1} How to Climb :mountain|[2,*] :count Routes up :mountain', $routes->count(), ['count' => $routes->count(), 'mountain' => $mountain->name]) }}</h2>
                    <p class="mt-5 text-[17px] leading-relaxed text-ink-700">{{ __('Each route has its own guide with a map of the trail, the camps and their altitudes, and a day-by-day plan.') }}</p>
                </div>
                <div class="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($routes as $route)
                        <x-mountain-route-card :route="$route" :mountain="$mountain" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Compare routes --}}
    @if ($routes->count() > 1)
        <section id="compare" class="section-pad scroll-mt-28 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="label-caps text-safari-600">{{ __('Side by Side') }}</p>
                <h2 class="heading-lg mt-3 text-ink-900">{{ __('Compare the :mountain Routes', ['mountain' => $mountain->name]) }}</h2>

                <div class="mt-10 overflow-x-auto ring-1 ring-safari-100">
                    <table class="w-full min-w-[820px] text-left text-[15px]">
                        <thead class="bg-safari-50 text-[11px] font-semibold uppercase tracking-[0.12em] text-safari-700">
                            <tr>
                                <th scope="col" class="px-5 py-4">{{ __('Route') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('Days') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('Distance') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('Difficulty') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('Sleeping') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('Crowds') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('Starts at') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-safari-100">
                            @foreach ($routes as $route)
                                <tr class="align-top transition hover:bg-safari-50/60">
                                    <th scope="row" class="px-5 py-4 font-display text-lg font-semibold text-ink-900">
                                        <a href="{{ route('mountains.routes.show', [$mountain->slug, $route->slug]) }}" class="hover:text-safari-600">{{ $route->name }}</a>
                                    </th>
                                    <td class="whitespace-nowrap px-5 py-4 text-ink-800">{{ $route->min_days ? ($route->max_days && $route->max_days !== $route->min_days ? $route->min_days.'–'.$route->max_days : $route->min_days) : '' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-ink-800">{{ $route->distance_km ? $route->distance_km.' km' : '' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-ink-800"><x-difficulty-meter :level="$route->difficultyLevel()" :label="$route->difficultyLabel()" /></td>
                                    <td class="whitespace-nowrap px-5 py-4 text-ink-800">{{ $route->accommodationLabel() }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-ink-800">{{ $route->trafficLabel() }}</td>
                                    <td class="px-5 py-4 text-ink-800">{{ $route->start_point }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    {{-- Map of all routes --}}
    @if ($mapRoutes)
        <section id="map" class="section-pad scroll-mt-28 bg-safari-50">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="label-caps text-safari-600">{{ __('Map') }}</p>
                    <h2 class="heading-lg mt-3 text-ink-900">{{ trans_choice('{1} :mountain Route Map|[2,*] Map of the :mountain Routes', count($mapRoutes), ['mountain' => $mountain->name]) }}</h2>
                    @if (count($mapRoutes) > 1)
                        <p class="mt-5 text-[17px] leading-relaxed text-ink-700">{{ __('Press a route on the map or in the list to highlight it, then open its guide.') }}</p>
                    @endif
                </div>
                <x-mountain-map class="mt-10" mode="overview" :routes="$mapRoutes" :label="__('Map of the :mountain routes', ['mountain' => $mountain->name])" />

                @if ($heights)
                    <div class="mt-16">
                        <h3 class="font-display text-2xl font-semibold text-ink-900 sm:text-3xl">{{ __('Heights on :mountain', ['mountain' => $mountain->name]) }}</h3>
                        <p class="mt-3 max-w-2xl text-[15px] leading-relaxed text-ink-700">{{ __('Every gate, camp and high point on the routes, in metres and feet, from the summit down. The coloured dots show which routes pass each one.') }}</p>

                        <div class="mt-8 overflow-x-auto rounded-sm bg-white ring-1 ring-safari-100">
                            <table class="w-full min-w-[640px] text-left text-[15px]">
                                <thead class="bg-espresso-950 text-[11px] font-semibold uppercase tracking-[0.12em] text-safari-200">
                                    <tr>
                                        <th scope="col" class="px-5 py-4">{{ __('Gate, camp or peak') }}</th>
                                        <th scope="col" class="px-5 py-4 text-right">{{ __('Metres') }}</th>
                                        <th scope="col" class="px-5 py-4 text-right">{{ __('Feet') }}</th>
                                        <th scope="col" class="px-5 py-4">{{ __('Routes') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-safari-100">
                                    @foreach ($heights as $point)
                                        @php
                                            $isSummit = $point['kind'] === 'summit';
                                        @endphp
                                        <tr @class(['align-middle', 'bg-safari-50' => $isSummit])>
                                            <th scope="row" class="px-5 py-3.5">
                                                <span @class(['block font-display text-[17px] font-semibold', 'text-[#b8432f]' => $isSummit, 'text-ink-900' => ! $isSummit])>{{ $point['name'] }}</span>
                                                <span class="block text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-500">{{ $kindLabels[$point['kind']] ?? $kindLabels['camp'] }}</span>
                                            </th>
                                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-ink-900">{{ \App\Support\Altitude::number($point['altitude']) }} m</td>
                                            <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-ink-700">{{ \App\Support\Altitude::number(\App\Support\Altitude::feet($point['altitude'])) }} ft</td>
                                            <td class="px-5 py-3.5">
                                                <ul class="flex flex-wrap gap-1.5" aria-label="{{ __('Routes') }}">
                                                    @foreach ($point['routes'] as $position)
                                                        <li class="inline-flex items-center gap-1.5 rounded-full bg-safari-50 px-2.5 py-1 text-xs text-ink-800 ring-1 ring-safari-100">
                                                            <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $routeColour($position) }}" aria-hidden="true"></span>
                                                            {{ $mappedRoutes[$position]->name }}
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- Our packages --}}
    @if ($tours->isNotEmpty())
        <section id="packages" class="section-pad scroll-mt-28 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="label-caps text-safari-600">{{ __('Our Climbs') }}</p>
                    <h2 class="heading-lg mt-3 text-ink-900">{{ __('Ready-to-Book :mountain Climbs', ['mountain' => $mountain->name]) }}</h2>
                </div>
                <div class="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($tours as $tour)
                        <x-tour-card :tour="$tour" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- FAQs --}}
    @if ($faqs)
        <section id="faqs" class="scroll-mt-28 bg-safari-50 py-16 lg:py-20">
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                <p class="label-caps text-safari-600">{{ __('Good to Know') }}</p>
                <h2 class="heading-lg mt-3 text-ink-900">{{ __(':mountain: Frequently Asked Questions', ['mountain' => $mountain->name]) }}</h2>
                <div class="mt-8 space-y-3">
                    @foreach ($faqs as $faq)
                        <details class="group bg-white px-6 py-5 ring-1 ring-safari-100 open:ring-safari-300">
                            <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-display text-lg font-semibold text-ink-900 [&::-webkit-details-marker]:hidden">
                                {{ $faq['question'] ?? '' }}
                                <span class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-safari-50 text-lg text-safari-700 transition group-open:rotate-45">+</span>
                            </summary>
                            <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ $faq['answer'] ?? '' }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Other mountains --}}
    @if ($otherMountains->isNotEmpty())
        <section class="section-pad bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="label-caps text-safari-600">{{ __('Keep Exploring') }}</p>
                        <h2 data-seo-ignore class="heading-lg mt-3 text-ink-900">{{ __('More Mountains in Tanzania') }}</h2>
                    </div>
                    <a href="{{ route('mountains.index') }}" class="text-xs font-semibold uppercase tracking-[0.14em] text-safari-700 hover:text-safari-800">{{ __('All mountains') }} <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($otherMountains as $other)
                        @php $otherMedia = $other->getFirstMedia('hero'); @endphp
                        <a href="{{ route('mountains.show', $other->slug) }}" class="group relative isolate flex aspect-[4/3] flex-col justify-end overflow-hidden bg-espresso-950 p-6 text-white">
                            @if ($otherMedia)
                                <img src="{{ $otherMedia->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($otherMedia, $other->name) }}" loading="lazy" class="absolute inset-0 -z-10 h-full w-full object-cover transition duration-700 group-hover:scale-105">
                            @endif
                            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-espresso-950/90 via-espresso-950/30 to-transparent"></div>
                            <p class="label-caps text-safari-300">{{ $other->elevation_m ? \App\Support\Altitude::number($other->elevation_m).' m' : '' }}</p>
                            <h3 class="mt-1 font-display text-2xl font-normal italic">{{ $other->name }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta-banner title="{{ __('Ready to Climb :mountain?', ['mountain' => $mountain->name]) }}">
        {{ __('Tell us your dates, your fitness and what you want to see. We will recommend the mountain and route that give you the best chance of a great climb.') }}
    </x-cta-banner>
</x-layout>

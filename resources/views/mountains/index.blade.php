@php
    $lead = $mountains->first();
    $heroMedia = \App\Support\SiteImages::media('mountains_hero') ?? $lead?->getFirstMedia('hero');
    $title = \App\Support\Seo\StaticPages::title('mountains');
    $description = \App\Support\Seo\StaticPages::description('mountains');

    $jsonLd = collect([
        \App\Support\Seo::breadcrumbs([
            ['name' => __('Home'), 'url' => route('home')],
            ['name' => __('Mountains'), 'url' => route('mountains.index')],
        ]),
        [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => __('Mountains of Tanzania'),
            'itemListElement' => $mountains->values()->map(fn ($mountain, $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $mountain->name,
                'url' => route('mountains.show', $mountain->slug),
            ])->all(),
        ],
    ])->map(fn (array $data) => view('components.json-ld', ['data' => $data])->render())->implode("\n");
@endphp

<x-layout :title="$title" :description="$description" :canonical="route('mountains.index')" :image="$heroMedia?->getUrl('hero')" :jsonLd="$jsonLd">
    {{-- Hero --}}
    <section class="relative isolate flex min-h-[62vh] items-end overflow-hidden bg-espresso-950">
        @if ($heroMedia)
            <img src="{{ $heroMedia->getUrl('hero') }}" alt="{{ \App\Support\Seo::altText($heroMedia, (string) $lead?->name) }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/50 to-espresso-950/10"></div>

        <div class="relative mx-auto w-full max-w-7xl px-4 pb-16 pt-28 sm:px-6 lg:px-8">
            <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                <span class="mx-2">/</span>
                <span class="text-safari-300">{{ __('Mountains') }}</span>
            </nav>
            <p class="mt-6 text-xs font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Trekking & Climbing in Tanzania') }}</p>
            <h1 class="heading-hero mt-3 max-w-4xl text-white">{{ __('The Mountains of Tanzania') }}</h1>
            <div class="mt-5 h-px w-16 bg-safari-400"></div>
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/85">{{ __('From the Roof of Africa to an active volcano in the Rift Valley: every mountain we climb, with its routes, camps, altitudes and maps.') }}</p>
            <x-photo-credit :media="$heroMedia" class="mt-8" />
        </div>
    </section>

    {{-- Mountain cards --}}
    <section class="section-pad bg-safari-50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="label-caps text-safari-600">{{ __('Choose Your Mountain') }}</p>
                <h2 class="heading-lg mt-3 text-ink-900">{{ __('Every Summit Is a Different Climb') }}</h2>
                <p class="mt-5 text-[17px] leading-relaxed text-ink-700">{{ __('Tanzania\'s mountains are all volcanoes, but no two are alike. Kilimanjaro is a week-long walk through five climate zones. Meru is a steep crater rim above a national park. Ol Doinyo Lengai is climbed in a single night, and Hanang is a quiet summit far from any crowd.') }}</p>
            </div>

            <div class="mt-12 grid gap-8 md:grid-cols-2">
                @foreach ($mountains as $mountain)
                    @php
                        $media = $mountain->getFirstMedia('hero');
                        $routeCount = $mountain->publishedRoutes->count();
                        $days = $mountain->publishedRoutes->pluck('min_days')->filter();
                        $maxDays = $mountain->publishedRoutes->map(fn ($route) => $route->max_days ?: $route->min_days)->filter();
                    @endphp
                    <a href="{{ route('mountains.show', $mountain->slug) }}" class="group relative isolate flex min-h-[26rem] flex-col justify-end overflow-hidden bg-espresso-950 text-white">
                        @if ($media)
                            <img src="{{ $media->getUrl('hero') }}" alt="{{ \App\Support\Seo::altText($media, $mountain->name) }}" loading="lazy" class="absolute inset-0 -z-10 h-full w-full object-cover transition duration-700 group-hover:scale-105">
                        @endif
                        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-espresso-950 via-espresso-950/55 to-transparent"></div>

                        @if ($mountain->elevation_m)
                            <span class="absolute right-5 top-5 rounded-sm bg-white/95 px-3 py-2 text-center text-ink-900">
                                <span class="block font-display text-xl font-semibold leading-none">{{ \App\Support\Altitude::number($mountain->elevation_m) }} m</span>
                                <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.12em] text-safari-700">{{ \App\Support\Altitude::number(\App\Support\Altitude::feet($mountain->elevation_m)) }} ft</span>
                            </span>
                        @endif

                        <div class="p-7 sm:p-9">
                            @if ($mountain->location)
                                <p class="label-caps text-safari-300">{{ $mountain->location }}</p>
                            @endif
                            <h3 class="mt-2 font-display text-3xl font-normal italic sm:text-4xl">{{ $mountain->name }}</h3>
                            @if ($mountain->summary)
                                <p class="mt-3 max-w-xl text-[15px] leading-relaxed text-white/85">{{ $mountain->summary }}</p>
                            @endif
                            <div class="mt-5 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-semibold uppercase tracking-[0.12em] text-white/80">
                                @if ($routeCount)
                                    <span>{{ trans_choice('{1} :count route|[2,*] :count routes', $routeCount, ['count' => $routeCount]) }}</span>
                                @endif
                                @if ($days->isNotEmpty())
                                    <span>{{ $days->min() === $maxDays->max() ? trans_choice('{1} :count day|[2,*] :count days', $days->min(), ['count' => $days->min()]) : __(':from–:to days', ['from' => $days->min(), 'to' => $maxDays->max()]) }}</span>
                                @endif
                                <span class="ml-auto inline-flex items-center gap-2 text-safari-300 transition group-hover:text-white">{{ __('Explore') }} <span aria-hidden="true">&rarr;</span></span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- At a glance --}}
    @if ($mountains->count() > 1)
        <section class="section-pad bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="label-caps text-safari-600">{{ __('At a Glance') }}</p>
                <h2 class="heading-lg mt-3 text-ink-900">{{ __('Compare Tanzania\'s Mountains') }}</h2>

                <div class="mt-10 overflow-x-auto ring-1 ring-safari-100">
                    <table class="w-full min-w-[640px] text-left text-[15px]">
                        <thead class="bg-safari-50 text-[11px] font-semibold uppercase tracking-[0.12em] text-safari-700">
                            <tr>
                                <th scope="col" class="px-5 py-4">{{ __('Mountain') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('Height') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('Time needed') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('Difficulty') }}</th>
                                <th scope="col" class="px-5 py-4">{{ __('Best months') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-safari-100">
                            @foreach ($mountains as $mountain)
                                @php
                                    $routes = $mountain->publishedRoutes;
                                    $from = $routes->pluck('min_days')->filter()->min();
                                    $to = $routes->map(fn ($route) => $route->max_days ?: $route->min_days)->filter()->max();
                                    $hardest = $routes->sortByDesc(fn ($route) => $route->difficultyLevel())->first();
                                    $easiest = $routes->filter(fn ($route) => $route->difficultyLevel())->sortBy(fn ($route) => $route->difficultyLevel())->first();
                                @endphp
                                <tr class="align-top">
                                    <th scope="row" class="px-5 py-4 font-display text-lg font-semibold text-ink-900">
                                        <a href="{{ route('mountains.show', $mountain->slug) }}" class="hover:text-safari-600">{{ $mountain->name }}</a>
                                    </th>
                                    <td class="px-5 py-4 text-ink-800">{{ $mountain->elevationLabel() }}</td>
                                    <td class="px-5 py-4 text-ink-800">
                                        @if ($from)
                                            {{ $from === $to ? trans_choice('{1} :count day|[2,*] :count days', $from, ['count' => $from]) : __(':from–:to days', ['from' => $from, 'to' => $to]) }}
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-ink-800">
                                        @if ($easiest && $hardest)
                                            {{ $easiest->difficultyLevel() === $hardest->difficultyLevel() ? $hardest->difficultyLabel() : $easiest->difficultyLabel().' – '.$hardest->difficultyLabel() }}
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-ink-800">{{ $mountain->best_time }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    <x-cta-banner :title="__('Not Sure Which Mountain or Route?')">
        {{ __('Tell us your dates, your fitness and what you want to see. We will recommend the mountain and route that give you the best chance of a great climb.') }}
    </x-cta-banner>
</x-layout>

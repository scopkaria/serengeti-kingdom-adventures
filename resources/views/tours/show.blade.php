@php
    $indexRoute = match ($type) {
        'trekking' => 'trekking.index',
        'zanzibar' => 'zanzibar.index',
        default => 'tours.index',
    };
    $indexLabel = match ($type) {
        'trekking' => __('Kilimanjaro Trekking'),
        'zanzibar' => __('Zanzibar Beach Holidays'),
        default => __('Safari Tours'),
    };
    $galleryImages = $tour->getMedia('gallery');
    $heroMedia = $tour->getFirstMedia('featured_image') ?: $galleryImages->first();
    $heroImage = $heroMedia?->getUrl('hero');
    $heroAlt = \App\Support\Seo::altText($heroMedia, $tour->name);

    $hasVideo = $tour->getFirstMedia('video') || $tour->videoEmbedUrl();
    $routePoints = $tour->routePoints();
    $routeLabel = $type === 'trekking' ? __('Trek Route') : __('Safari Route');

    $toc = collect([
        'overview' => $tour->overview ? __('Overview') : null,
        'video' => $hasVideo ? __('Video') : null,
        'route' => $routePoints ? $routeLabel : null,
        'itinerary' => $tour->itinerary ? __('Itinerary') : null,
        'included' => ($tour->inclusions || $tour->exclusions) ? "What's Included" : null,
        'lodges' => $relatedAccommodations->isNotEmpty() ? 'Camps & Lodges' : null,
        'gallery' => $galleryImages->isNotEmpty() ? 'Gallery' : null,
        'reviews' => $tour->testimonials->isNotEmpty() ? 'Reviews' : null,
    ])->filter();
@endphp

<x-layout
    :title="$tour->seoTitle()"
    :description="$tour->seoDescription()"
    :canonical="$tour->seoCanonicalUrl()"
    :noindex="$tour->noindex"
    :image="$tour->getFirstMediaUrl('featured_image', 'card') ?: null"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => 'Home', 'url' => route('home')],
        ['name' => $indexLabel, 'url' => route($indexRoute)],
        ['name' => $tour->name, 'url' => $tour->seoCanonicalUrl()],
    ])])"
>
    <section class="relative isolate flex min-h-[70vh] items-end overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="{{ $heroAlt }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/25 to-espresso-950/10"></div>
        <div class="relative mx-auto w-full max-w-7xl px-4 pb-14 pt-28 sm:px-6 lg:px-8">
            <p class="eyebrow text-safari-300">
                {{ $indexLabel }}
                @if ($tour->is_new)<x-new-badge class="ml-3 px-3 py-1" />@endif
            </p>
            <h1 class="mt-3 max-w-3xl font-display text-4xl font-semibold text-white sm:text-5xl">{{ $tour->name }}</h1>
        </div>
    </section>

    <div class="border-b border-safari-200 bg-safari-200/60">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-6 px-4 py-6 sm:px-6 md:grid-cols-4 lg:px-8">
            @if ($tour->destinations->isNotEmpty())
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-safari-800">{{ __('Destinations') }}</p>
                    <p class="mt-1 font-display text-base text-ink-900">{{ $tour->destinations->pluck('name')->join(', ') }}</p>
                </div>
            @endif
            @if ($tour->duration_days)
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-safari-800">{{ __('Duration') }}</p>
                    <p class="mt-1 font-display text-base text-ink-900">{{ __(':count Days', ['count' => $tour->duration_days]) }}</p>
                </div>
            @endif
            @if ($tour->max_altitude)
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-safari-800">{{ __('Max Altitude') }}</p>
                    <p class="mt-1 font-display text-base text-ink-900">{{ number_format($tour->max_altitude) }}m</p>
                </div>
            @endif
            @if ($tour->priceLabel())
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-safari-800">{{ __('Price') }}</p>
                    <p class="mt-1 font-display text-base text-ink-900">{{ $tour->priceLabel() }} <span class="text-xs font-normal text-ink-600">{{ __('per person') }}</span></p>
                </div>
            @endif
        </div>
    </div>

    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-12 px-4 py-14 sm:px-6 lg:grid-cols-3 lg:px-8">
        <div class="lg:col-span-2">
            @if ($tour->overview)
                <div id="overview" class="prose-content scroll-mt-28">
                    {!! $tour->overview !!}
                </div>
            @endif

            @include('partials.tour-video')

            @if ($routePoints)
                <h2 id="route" class="mt-12 scroll-mt-28 font-display text-2xl font-semibold text-ink-900">{{ $routeLabel }}</h2>
                <x-safari-map class="mt-6" mode="route" :points="$routePoints" :label="$routeLabel" />
                <ol class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ink-700">
                    @foreach ($routePoints as $point)
                        <li class="flex items-center gap-2">
                            @unless ($loop->first)<span class="text-safari-400" aria-hidden="true">&rarr;</span>@endunless
                            <a href="{{ $point['url'] }}" class="font-semibold text-safari-700 hover:text-safari-800">{{ $point['name'] }}</a>
                        </li>
                    @endforeach
                </ol>
            @endif

            @if ($tour->itinerary)
                <h2 id="itinerary" class="mt-12 scroll-mt-28 font-display text-2xl font-semibold text-ink-900">{{ __('Day-by-Day Itinerary') }}</h2>
                <div x-data="{ open: 1 }" class="mt-6 space-y-3">
                    @foreach ($tour->itinerary as $index => $day)
                        <div class="rounded-xl border border-safari-100 bg-white">
                            <button
                                type="button"
                                @click="open = (open === {{ $index }}) ? null : {{ $index }}"
                                class="flex w-full items-center justify-between px-5 py-4 text-left"
                            >
                                <span class="font-display text-base font-semibold text-ink-900">
                                    @if (!empty($day['day'])){{ __('Day :number', ['number' => $day['day']]) }}: @endif{{ $day['title'] }}
                                </span>
                                <span x-text="open === {{ $index }} ? '−' : '+'" class="text-safari-600"></span>
                            </button>
                            <div x-show="open === {{ $index }}" x-cloak class="px-5 pb-4 text-sm text-ink-700">
                                @if (!empty($day['camp']) || !empty($day['altitude']) || !empty($day['distance']) || !empty($day['hours']))
                                    <p class="mb-2 flex flex-wrap gap-3 text-xs font-semibold uppercase tracking-wide text-safari-600">
                                        @if (!empty($day['camp']))<span>{{ $day['camp'] }}</span>@endif
                                        @if (!empty($day['altitude']))<span>{{ $day['altitude'] }}</span>@endif
                                        @if (!empty($day['distance']))<span>{{ $day['distance'] }}</span>@endif
                                        @if (!empty($day['hours']))<span>{{ __(':hours hrs hiking', ['hours' => $day['hours']]) }}</span>@endif
                                    </p>
                                @endif
                                {{-- Written in the admin's rich-text editor, so it is HTML. --}}
                                <div class="prose-content text-sm">{!! $day['description'] ?? '' !!}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($tour->inclusions || $tour->exclusions)
                <div id="included" class="mt-12 scroll-mt-28 grid gap-8 sm:grid-cols-2">
                    @if ($tour->inclusions)
                        <div>
                            <h3 class="font-display text-lg font-semibold text-ink-900">{{ __('Included') }}</h3>
                            <ul class="mt-3 space-y-2 text-sm text-ink-700">
                                @foreach ($tour->inclusions as $item)
                                    <li class="flex gap-2"><span class="text-safari-600">✓</span>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($tour->exclusions)
                        <div>
                            <h3 class="font-display text-lg font-semibold text-ink-900">{{ __('Not Included') }}</h3>
                            <ul class="mt-3 space-y-2 text-sm text-ink-700">
                                @foreach ($tour->exclusions as $item)
                                    <li class="flex gap-2"><span class="text-ink-400">✕</span>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            @if ($tour->fitness_requirements || $tour->what_to_bring)
                <div class="mt-12 grid gap-8 sm:grid-cols-2">
                    @if ($tour->fitness_requirements)
                        <div>
                            <h3 class="font-display text-lg font-semibold text-ink-900">{{ __('Fitness Requirements') }}</h3>
                            <ul class="mt-3 space-y-2 text-sm text-ink-700">
                                @foreach ($tour->fitness_requirements as $item)
                                    <li class="flex gap-2"><span class="text-safari-600">&bull;</span>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($tour->what_to_bring)
                        <div>
                            <h3 class="font-display text-lg font-semibold text-ink-900">{{ __('What to Bring') }}</h3>
                            <ul class="mt-3 space-y-2 text-sm text-ink-700">
                                @foreach ($tour->what_to_bring as $item)
                                    <li class="flex gap-2"><span class="text-safari-600">&bull;</span>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            @if ($relatedAccommodations->isNotEmpty())
                <h2 id="lodges" class="mt-12 scroll-mt-28 font-display text-2xl font-semibold text-ink-900">{{ __('Camps & Lodges') }}</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2">
                    @foreach ($relatedAccommodations as $accommodation)
                        <x-accommodation-card :accommodation="$accommodation" />
                    @endforeach
                </div>
            @endif

            @if ($galleryImages->isNotEmpty())
                <h2 id="gallery" class="mt-12 scroll-mt-28 font-display text-2xl font-semibold text-ink-900">{{ __('Gallery') }}</h2>
                <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($galleryImages as $media)
                        <img src="{{ $media->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($media, $tour->name) }}" loading="lazy" class="aspect-square rounded-lg object-cover">
                    @endforeach
                </div>
            @endif

            @if ($tour->testimonials->isNotEmpty())
                <h2 id="reviews" class="mt-12 scroll-mt-28 font-display text-2xl font-semibold text-ink-900">{{ __('Guest Reviews') }}</h2>
                <div class="mt-6 space-y-6">
                    @foreach ($tour->testimonials as $testimonial)
                        <blockquote class="rounded-xl bg-white p-6 ring-1 ring-safari-100">
                            <p class="font-display text-lg italic text-ink-800">&ldquo;{{ $testimonial->quote }}&rdquo;</p>
                            <footer class="mt-3 text-sm font-semibold text-ink-900">
                                {{ $testimonial->author_name }}
                                @if ($testimonial->author_country)
                                    <span class="font-normal text-ink-600">&middot; {{ $testimonial->author_country }}</span>
                                @endif
                            </footer>
                        </blockquote>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="lg:col-span-1">
            <div class="sticky top-28 space-y-4">
                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-safari-100">
                    <h3 class="font-display text-lg font-semibold text-ink-900">{{ __('Interested in this trip?') }}</h3>
                    <p class="mt-2 text-sm text-ink-700">{{ __('Tell us your travel dates and group size, and our team will build a tailored quote.') }}</p>
                    <a
                        href="{{ route('plan-safari') }}?tour_id={{ $tour->id }}"
                        class="btn-solid mt-4 flex"
                    >
                        {{ __('Request This Itinerary') }}
                    </a>
                    <x-wishlist-heart :tour="$tour" labelled class="mt-3 w-full" />

                    @if ($toc->isNotEmpty())
                        <div class="mt-6 border-t border-safari-100 pt-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-600">{{ __('On This Page') }}</p>
                            <ul class="mt-2 space-y-1.5 text-sm">
                                @foreach ($toc as $anchor => $label)
                                    <li><a href="#{{ $anchor }}" class="text-safari-600 hover:text-safari-700">{{ $label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($tour->destinations->isNotEmpty())
                        <div class="mt-6 border-t border-safari-100 pt-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-600">{{ __('Destinations Visited') }}</p>
                            <ul class="mt-2 space-y-1 text-sm">
                                @foreach ($tour->destinations as $destination)
                                    <li><a href="{{ route('destinations.show', $destination->slug) }}" class="text-safari-600 hover:text-safari-700">{{ $destination->name }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <x-add-ons-card :tour="$tour" />
            </div>
        </aside>
    </div>

    @if ($relatedTours->isNotEmpty())
        <section class="bg-white py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="eyebrow">{{ __('More Inspiration') }}</p>
                <h2 data-seo-ignore class="mt-2 font-display text-2xl font-semibold text-ink-900 sm:text-3xl">{{ __('You May Also Like') }}</h2>
                <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    @foreach ($relatedTours as $related)
                        <x-tour-card :tour="$related" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta-banner :title="__('Request This Itinerary')" :button-url="route('plan-safari').'?tour_id='.$tour->id">
        {{ __('Our team typically responds within 24 hours with availability and a tailored quote.') }}
    </x-cta-banner>
</x-layout>

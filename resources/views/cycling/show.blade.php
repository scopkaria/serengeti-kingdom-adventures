@php
    $tour = $ride;
    $galleryImages = $ride->getMedia('gallery');
    $heroMedia = $ride->getFirstMedia('featured_image') ?: $galleryImages->first();
    $heroImage = $heroMedia?->getUrl('hero');
    $hasVideo = $ride->getFirstMedia('video') || $ride->videoEmbedUrl();
    $included = $ride->includedItems();
    $excluded = array_values(array_filter((array) $ride->exclusions));

    $toc = collect([
        'overview' => $ride->overview ? __('Overview') : null,
        'included' => ($included || $excluded) ? __('What’s Included') : null,
        'video' => $hasVideo ? __('Video') : null,
        'ride' => $ride->hasRide() ? __('Cycling Route') : null,
        'gallery' => $galleryImages->isNotEmpty() ? __('Gallery') : null,
    ])->filter();

    $facts = array_filter([
        __('Distance') => $ride->rideDistanceLabel(),
        __('Riding time') => $ride->rideTimeLabel(),
        __('Difficulty') => $ride->rideDifficultyLabel(),
        __('Highest point') => $ride->max_altitude ? \App\Support\Altitude::number($ride->max_altitude).' m' : null,
        __('Price') => __(':price per person, as an add-on', ['price' => '$'.number_format(\App\Models\BikeRide::addOnPrice())]),
    ]);
@endphp

<x-layout
    :title="$ride->seoTitle()"
    :description="$ride->seoDescription()"
    :canonical="$ride->seoCanonicalUrl()"
    :noindex="$ride->noindex"
    :image="$ride->getFirstMediaUrl('featured_image', 'card') ?: null"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => 'Home', 'url' => route('home')],
        ['name' => __('Cycling'), 'url' => route('cycling.index')],
        ['name' => $ride->name, 'url' => $ride->seoCanonicalUrl()],
    ])])"
>
    <section class="relative isolate flex min-h-[70vh] items-end overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="{{ \App\Support\Seo::altText($heroMedia, $ride->name) }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/25 to-espresso-950/10"></div>
        <div class="relative mx-auto w-full max-w-7xl px-4 pb-14 pt-28 sm:px-6 lg:px-8">
            <p class="eyebrow text-safari-300">
                <a href="{{ route('cycling.index') }}" class="hover:text-white">{{ __('Guided Bike Rides') }}</a>
                @if ($ride->is_new)<x-new-badge class="ml-3 px-3 py-1" />@endif
            </p>
            <h1 class="mt-3 max-w-3xl font-display text-4xl font-semibold text-white sm:text-5xl">{{ $ride->name }}</h1>
        </div>
    </section>

    @if ($facts)
        <div class="border-b border-safari-200 bg-safari-200/60">
            <div class="mx-auto grid max-w-7xl grid-cols-2 gap-6 px-4 py-6 sm:px-6 md:grid-cols-5 lg:px-8">
                @foreach ($facts as $label => $value)
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-safari-800">{{ $label }}</p>
                        <p class="mt-1 font-display text-base text-ink-900">{{ $value }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-12 px-4 py-14 sm:px-6 lg:grid-cols-3 lg:px-8">
        <div class="lg:col-span-2">
            @if ($ride->overview)
                <div id="overview" class="prose-content scroll-mt-28">
                    {!! $ride->overview !!}
                </div>
            @endif

            @if ($included || $excluded)
                <section id="included" class="mt-12 scroll-mt-28" data-ride-included>
                    <h2 class="font-display text-2xl font-semibold text-ink-900">{{ __('What’s Included') }}</h2>
                    <div class="mt-6 grid gap-8 sm:grid-cols-2">
                        @if ($included)
                            <div>
                                <h3 class="font-display text-lg font-semibold text-ink-900">{{ __('Included') }}</h3>
                                <ul class="mt-3 space-y-2 text-sm text-ink-700">
                                    @foreach ($included as $item)
                                        <li class="flex gap-2"><span class="text-safari-600" aria-hidden="true">✓</span>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($excluded)
                            <div>
                                <h3 class="font-display text-lg font-semibold text-ink-900">{{ __('Not Included') }}</h3>
                                <ul class="mt-3 space-y-2 text-sm text-ink-700">
                                    @foreach ($excluded as $item)
                                        <li class="flex gap-2"><span class="text-ink-400" aria-hidden="true">✕</span>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            @include('partials.tour-video', ['videoHeading' => __('Watch the Ride')])

            @include('partials.ride-route')

            @if ($galleryImages->isNotEmpty())
                <h2 id="gallery" class="mt-12 scroll-mt-28 font-display text-2xl font-semibold text-ink-900">{{ __('Gallery') }}</h2>
                <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($galleryImages as $media)
                        <img src="{{ $media->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($media, $ride->name) }}" loading="lazy" class="aspect-square rounded-lg object-cover">
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="lg:col-span-1">
            <div class="sticky top-28 space-y-4">
                <x-bike-addon-card :ride="$ride" />

                @if ($toc->isNotEmpty() || $ride->destinations->isNotEmpty())
                    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-safari-100">
                        @if ($toc->isNotEmpty())
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-600">{{ __('On This Page') }}</p>
                            <ul class="mt-2 space-y-1.5 text-sm">
                                @foreach ($toc as $anchor => $label)
                                    <li><a href="#{{ $anchor }}" class="text-safari-600 hover:text-safari-700">{{ $label }}</a></li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($ride->destinations->isNotEmpty())
                            <div class="{{ $toc->isNotEmpty() ? 'mt-6 border-t border-safari-100 pt-4' : '' }}">
                                <p class="text-xs font-semibold uppercase tracking-wide text-ink-600">{{ __('Where You Ride') }}</p>
                                <ul class="mt-2 space-y-1 text-sm">
                                    @foreach ($ride->destinations as $destination)
                                        <li><a href="{{ route('destinations.show', $destination->slug) }}" class="text-safari-600 hover:text-safari-700">{{ $destination->name }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </aside>
    </div>

    @if ($otherRides->isNotEmpty())
        <section class="bg-white py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="eyebrow">{{ __('Guided Bike Rides') }}</p>
                <h2 data-seo-ignore class="mt-2 font-display text-2xl font-semibold text-ink-900 sm:text-3xl">{{ __('More Rides') }}</h2>
                <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    @foreach ($otherRides as $other)
                        <x-ride-card :ride="$other" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta-banner :title="__('Add a Bike Ride to Your Trip')" :button-url="route('plan-safari').'?'.http_build_query(['bike' => 1, 'bike_ride_id' => $ride->id])">
        {{ __('Tell us about your trip and we will fit the ride into your itinerary.') }}
    </x-cta-banner>
</x-layout>

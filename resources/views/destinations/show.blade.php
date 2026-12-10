@php
    $galleryImages = $destination->getMedia('gallery');
    $heroMedia = $galleryImages->first() ?: $destination->tours->first()?->getFirstMedia('featured_image');
    $heroImage = $heroMedia?->getUrl('hero');
    $heroAlt = \App\Support\Seo::altText($heroMedia, $destination->name);

    $keyFacts = $destination->key_facts
        ?: ($destination->best_time_to_visit ? [['label' => __('Best time to visit'), 'value' => $destination->best_time_to_visit]] : []);
    $faqs = $destination->faqs ?? [];

    // This destination highlighted among the others, so visitors see where it sits in Tanzania.
    $mapPoints = $destination->hasCoordinates()
        ? \App\Models\Destination::query()
            ->where('is_published', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->map(fn ($place) => $place->mapPoint() + ['current' => $place->is($destination)])
            ->sortBy('current')
            ->values()
            ->all()
        : [];

    $sections = array_filter([
        'overview' => $destination->description ? __('Overview') : null,
        'map' => $destination->hasCoordinates() ? __('Map') : null,
        'highlights' => $destination->highlights ? __('Highlights') : null,
        'tours' => $destination->tours->isNotEmpty() ? __('Safaris') : null,
        'stay' => $destination->accommodations->isNotEmpty() ? __('Where to Stay') : null,
        'faqs' => $faqs ? __('FAQs') : null,
    ]);

    $jsonLd = collect([
        \App\Support\Seo::breadcrumbs([
            ['name' => __('Home'), 'url' => route('home')],
            ['name' => __('Destinations'), 'url' => route('destinations.index')],
            ['name' => $destination->name, 'url' => $destination->seoCanonicalUrl()],
        ]),
        \App\Support\Seo::touristDestination($destination, $heroMedia?->getUrl('hero')),
        \App\Support\Seo::faqPage($faqs),
    ])->filter()->map(fn (array $data) => view('components.json-ld', ['data' => $data])->render())->implode("\n");
@endphp

<x-layout
    :title="$destination->seoTitle()"
    :description="$destination->seoDescription()"
    :canonical="$destination->seoCanonicalUrl()"
    :noindex="$destination->noindex"
    :image="$heroMedia?->getUrl('card')"
    :jsonLd="$jsonLd"
>
    {{-- Hero --}}
    <section class="relative isolate flex min-h-[70vh] items-end overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="{{ $heroAlt }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/40 to-espresso-950/10"></div>

        <div class="relative mx-auto w-full max-w-7xl px-4 pb-28 pt-28 sm:px-6 lg:px-8">
            <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                <span class="mx-2">/</span>
                <a href="{{ route('destinations.index') }}" class="hover:text-white">{{ __('Destinations') }}</a>
                <span class="mx-2">/</span>
                <span class="text-safari-300">{{ $destination->name }}</span>
            </nav>
            <h1 class="mt-6 max-w-4xl font-display text-4xl font-semibold leading-[1.05] text-white sm:text-5xl lg:text-6xl">
                {{ $destination->name }}
            </h1>
            @if ($destination->tagline)
                <p class="mt-5 max-w-2xl text-lg leading-relaxed text-white/85 sm:text-xl">{{ $destination->tagline }}</p>
            @endif
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Plan This Safari') }}</a>
                @if ($destination->tours->isNotEmpty())
                    <a href="#tours" class="btn-outline-light">{{ __('View Itineraries') }}</a>
                @endif
            </div>
            <x-photo-credit :media="$heroMedia" class="mt-8" />
        </div>
    </section>

    {{-- Key facts --}}
    @if ($keyFacts)
        <section class="relative z-10 mx-auto -mt-16 max-w-7xl px-4 sm:px-6 lg:px-8">
            <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl bg-safari-100 shadow-lg ring-1 ring-safari-100 {{ [1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3'][count($keyFacts)] ?? 'lg:grid-cols-4' }}">
                @foreach ($keyFacts as $fact)
                    <div class="bg-white px-6 py-6">
                        <dt class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-600">{{ $fact['label'] }}</dt>
                        <dd class="mt-2 font-display text-base font-semibold leading-snug text-ink-900 sm:text-lg">{{ $fact['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- Overview + sidebar --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
        <div class="grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-8">
                @if (count($sections) > 1)
                    <nav aria-label="{{ __('On this page') }}" class="mb-10 flex flex-wrap gap-2">
                        @foreach ($sections as $anchor => $label)
                            <a href="#{{ $anchor }}" class="rounded-sm border border-safari-200 bg-white px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-safari-700 transition hover:border-safari-600 hover:bg-safari-600 hover:text-white">{{ $label }}</a>
                        @endforeach
                    </nav>
                @endif

                @if ($destination->description)
                    <div id="overview" class="scroll-mt-28">
                        <p class="eyebrow">{{ __('Discover :name', ['name' => $destination->name]) }}</p>
                        <div class="prose-content destination-prose mt-4">
                            {!! $destination->description !!}
                        </div>
                    </div>
                @endif

                @if ($mapPoints)
                    <div id="map" class="mt-12 scroll-mt-28">
                        <p class="eyebrow">{{ __('Where It Is') }}</p>
                        <h2 class="mt-2 font-display text-2xl font-semibold text-ink-900 sm:text-3xl">{{ __(':name on the Map', ['name' => $destination->name]) }}</h2>
                        <x-safari-map class="mt-6" mode="place" :points="$mapPoints" :label="__(':name on the Map', ['name' => $destination->name])" />
                    </div>
                @endif
            </div>

            <aside class="lg:col-span-4">
                <div class="space-y-6 lg:sticky lg:top-28">
                    <div class="rounded-2xl bg-espresso-950 p-8 text-white shadow-lg">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Tailor-Made Safari') }}</p>
                        <p class="mt-3 font-display text-2xl font-semibold leading-snug">{{ __('Plan your :name journey', ['name' => $destination->name]) }}</p>
                        <p class="mt-3 text-sm leading-relaxed text-white/75">
                            {{ __('Our Tanzania-based specialists will match the right season, lodges and route to the way you like to travel.') }}
                        </p>
                        @if ($destination->best_time_to_visit)
                            <div class="mt-6 border-t border-white/10 pt-5">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/50">{{ __('Best time to visit') }}</p>
                                <p class="mt-1 text-sm font-semibold text-white">{{ $destination->best_time_to_visit }}</p>
                            </div>
                        @endif
                        <a href="{{ route('plan-safari') }}" class="btn-solid mt-6 w-full">{{ __('Start Planning') }}</a>
                        <a href="{{ \App\Support\ContactNumbers::whatsappUrl(__('Hello, I would like to plan a safari to :name.', ['name' => $destination->name])) }}" target="_blank" rel="noopener" class="btn-outline-light mt-3 w-full">{{ __('Chat on WhatsApp') }}</a>
                    </div>

                    @if ($destination->tours->isNotEmpty() || $destination->accommodations->isNotEmpty())
                        <div class="rounded-2xl bg-white p-6 ring-1 ring-safari-100">
                            <dl class="grid grid-cols-2 gap-4 text-center">
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.18em] text-ink-500">{{ __('Itineraries') }}</dt>
                                    <dd class="mt-1 font-display text-3xl font-semibold text-safari-700">{{ $destination->tours->count() }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.18em] text-ink-500">{{ __('Lodges & Camps') }}</dt>
                                    <dd class="mt-1 font-display text-3xl font-semibold text-safari-700">{{ $destination->accommodations->count() }}</dd>
                                </div>
                            </dl>
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </section>

    {{-- Highlights --}}
    @if ($destination->highlights)
        <section id="highlights" class="scroll-mt-28 bg-safari-50 py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="eyebrow">{{ __('Why Go') }}</p>
                    <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('Highlights of :name', ['name' => $destination->name]) }}</h2>
                    <div class="mt-4 h-px w-16 bg-safari-400"></div>
                </div>
                <div class="destination-highlights mt-10">
                    {!! $destination->highlights !!}
                </div>
            </div>
        </section>
    @endif

    {{-- Gallery --}}
    @if ($galleryImages->count() > 1)
        <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <p class="eyebrow">{{ __('Gallery') }}</p>
            <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __(':name in Pictures', ['name' => $destination->name]) }}</h2>
            <div class="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($galleryImages->take(12) as $index => $media)
                    <figure class="relative overflow-hidden rounded-xl {{ $index === 0 ? 'col-span-2 row-span-2' : '' }}">
                        <img
                            src="{{ $media->getUrl('card') }}"
                            alt="{{ \App\Support\Seo::altText($media, $destination->name) }}"
                            loading="lazy"
                            class="aspect-square h-full w-full object-cover"
                        >
                        @if ($media->getCustomProperty('credit'))
                            <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-espresso-950/80 to-transparent px-2 pb-1.5 pt-5"><x-photo-credit :media="$media" /></figcaption>
                        @endif
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Videos --}}
    @php($videos = $destination->getMedia('videos'))
    @if ($videos->isNotEmpty())
        <section class="section-pad bg-espresso-950">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="label-caps text-safari-400">{{ __('Safari in Motion') }}</p>
                <h2 class="mt-2 font-display text-3xl font-semibold text-white sm:text-4xl">{{ __(':name on Film', ['name' => $destination->name]) }}</h2>
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($videos->take(6) as $video)
                        <x-video-card :video="$video" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Tours --}}
    @if ($destination->tours->isNotEmpty())
        <section id="tours" class="scroll-mt-28 bg-white py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow">{{ __('Signature Journeys') }}</p>
                        <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __(':name Safaris', ['name' => $destination->name]) }}</h2>
                    </div>
                    <a href="{{ route('tours.index') }}" class="btn-outline">{{ __('All Safaris') }}</a>
                </div>
                <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($destination->tours as $tour)
                        <x-tour-card :tour="$tour" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Where to stay --}}
    @if ($destination->accommodations->isNotEmpty())
        <section id="stay" class="scroll-mt-28 bg-safari-50 py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="eyebrow">{{ __('Where to Stay') }}</p>
                <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('Lodges & Camps in :name', ['name' => $destination->name]) }}</h2>
                <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($destination->accommodations as $accommodation)
                        <x-accommodation-card :accommodation="$accommodation" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- FAQs --}}
    @if ($faqs)
        <section id="faqs" class="scroll-mt-28 mx-auto max-w-4xl px-4 py-20 sm:px-6 lg:px-8">
            <div class="text-center">
                <p class="eyebrow justify-center">{{ __('Good to Know') }}</p>
                <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __(':name FAQs', ['name' => $destination->name]) }}</h2>
                <div class="mx-auto mt-4 h-px w-16 bg-safari-400"></div>
            </div>
            <div class="mt-10 space-y-3">
                @foreach ($faqs as $index => $faq)
                    <details class="group rounded-2xl bg-white px-6 py-5 shadow-sm ring-1 ring-safari-100 open:ring-safari-300" @if ($index === 0) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-display text-lg font-semibold text-ink-900 [&::-webkit-details-marker]:hidden">
                            {{ $faq['question'] }}
                            <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-safari-50 text-safari-700 transition group-open:rotate-45">+</span>
                        </summary>
                        <p class="mt-4 leading-relaxed text-ink-700">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    {{-- More destinations --}}
    @if ($otherDestinations->isNotEmpty())
        <section class="border-t border-safari-100 bg-white py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow">{{ __('Keep Exploring') }}</p>
                        <h2 data-seo-ignore class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('More Tanzania Destinations') }}</h2>
                    </div>
                    <a href="{{ route('destinations.index') }}" class="btn-outline">{{ __('All Destinations') }}</a>
                </div>
                <div class="mt-10 grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach ($otherDestinations as $otherDestination)
                        <x-destination-card :destination="$otherDestination" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta-banner :title="__('Plan Your :name Safari', ['name' => $destination->name])">
        {{ __('Tell us when you\'d like to travel and what you\'d love to see — we\'ll design a private itinerary around :name.', ['name' => $destination->name]) }}
    </x-cta-banner>
</x-layout>

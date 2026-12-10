@php
    $galleryImages = $accommodation->getMedia('gallery');
    $heroMedia = $galleryImages->first();
    $heroImage = $heroMedia?->getUrl('hero');
    $heroAlt = \App\Support\Seo::altText($heroMedia, $accommodation->name);
    $destination = $accommodation->destination;

    $lightbox = $galleryImages->map(fn ($media) => [
        'src' => $media->getUrl('hero'),
        'alt' => \App\Support\Seo::altText($media, $accommodation->name),
    ])->values();

    $jsonLd = collect([
        \App\Support\Seo::breadcrumbs([
            ['name' => __('Home'), 'url' => route('home')],
            ['name' => __('Accommodation'), 'url' => route('accommodation.index')],
            ['name' => $accommodation->name, 'url' => $accommodation->seoCanonicalUrl()],
        ]),
        \App\Support\Seo::lodgingBusiness($accommodation),
    ])->map(fn (array $data) => view('components.json-ld', ['data' => $data])->render())->implode("\n");
@endphp

<x-layout
    :title="$accommodation->seoTitle()"
    :description="$accommodation->seoDescription()"
    :canonical="$accommodation->seoCanonicalUrl()"
    :noindex="$accommodation->noindex"
    :image="$heroMedia?->getUrl('card')"
    :jsonLd="$jsonLd"
>
    <div x-data="{ open: false, index: 0, images: @js($lightbox), show(i) { this.index = i; this.open = true }, step(d) { this.index = (this.index + d + this.images.length) % this.images.length } }" @keydown.escape.window="open = false" @keydown.arrow-right.window="open && step(1)" @keydown.arrow-left.window="open && step(-1)">

        {{-- Hero --}}
        <section class="relative isolate flex min-h-[70vh] items-end overflow-hidden bg-espresso-950">
            @if ($heroImage)
                <img src="{{ $heroImage }}" alt="{{ $heroAlt }}" class="absolute inset-0 h-full w-full object-cover">
            @endif
            <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/55 to-espresso-950/30"></div>

            <div class="relative mx-auto w-full max-w-7xl px-4 pb-16 pt-28 sm:px-6 lg:px-8">
                <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
                    <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                    <span class="mx-2">/</span>
                    <a href="{{ route('accommodation.index') }}" class="hover:text-white">{{ __('Accommodation') }}</a>
                    <span class="mx-2">/</span>
                    <span class="text-safari-300">{{ $accommodation->name }}</span>
                </nav>
                @if ($destination)
                    <a href="{{ route('destinations.show', $destination->slug) }}" class="mt-6 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.18em] text-safari-300 hover:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path fill-rule="evenodd" d="M9.69 18.933l.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 00.281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 103 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 002.273 1.765 11.842 11.842 0 00.976.544l.062.029.018.008.006.003zM10 11.25a2.25 2.25 0 100-4.5 2.25 2.25 0 000 4.5z" clip-rule="evenodd" /></svg>
                        {{ $destination->name }}
                    </a>
                @endif
                <h1 class="mt-3 max-w-4xl font-display text-4xl font-semibold leading-[1.05] text-white sm:text-5xl lg:text-6xl">{{ $accommodation->name }}</h1>
                @if ($accommodation->star_rating)
                    <p class="mt-3 text-lg tracking-widest text-safari-300" aria-label="{{ __(':count star rating', ['count' => $accommodation->star_rating]) }}">{{ str_repeat('★', $accommodation->star_rating) }}</p>
                @endif
                <div class="mt-8 flex flex-wrap gap-4">
                    <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Ask About Staying Here') }}</a>
                    @if ($galleryImages->isNotEmpty())
                        <button type="button" @click="show(0)" class="btn-outline-light">{{ __('View :count Photos', ['count' => $galleryImages->count()]) }}</button>
                    @endif
                </div>
            </div>
        </section>

        {{-- Photo mosaic --}}
        @if ($galleryImages->count() > 1)
            <section class="mx-auto max-w-7xl px-4 pt-12 sm:px-6 lg:px-8">
                @php
                    $mosaic = $galleryImages->take(5);
                    // Lead photo spans two rows; the rest fill the remaining cells without gaps.
                    $columns = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3', 4 => 'sm:grid-cols-4', 5 => 'sm:grid-cols-4'][$mosaic->count()];
                @endphp
                <div class="grid grid-cols-2 gap-3 {{ $columns }} sm:auto-rows-[200px] lg:auto-rows-[250px]">
                    @foreach ($mosaic as $index => $media)
                        @php
                            $span = match (true) {
                                $index === 0 && $mosaic->count() > 2 => 'col-span-2 row-span-2',
                                $index === 3 && $mosaic->count() === 4 => 'col-span-2',
                                default => '',
                            };
                        @endphp
                        <button
                            type="button"
                            @click="show({{ $index }})"
                            class="group relative aspect-[4/3] overflow-hidden rounded-2xl bg-safari-100 sm:aspect-auto {{ $span }}"
                        >
                            <img src="{{ $media->getUrl($index === 0 ? 'hero' : 'card') }}" alt="{{ \App\Support\Seo::altText($media, $accommodation->name) }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @if ($index === 4 && $galleryImages->count() > 5)
                                <span class="absolute inset-0 flex items-center justify-center bg-espresso-950/60 text-sm font-semibold uppercase tracking-wide text-white">{{ __('+:count more', ['count' => $galleryImages->count() - 5]) }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Overview + enquiry card --}}
        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
            <div class="grid gap-12 lg:grid-cols-12">
                <div class="lg:col-span-8">
                    <p class="eyebrow">{{ __('About the Lodge') }}</p>
                    <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('Staying at :name', ['name' => $accommodation->name]) }}</h2>
                    <div class="mt-4 h-px w-16 bg-safari-400"></div>

                    @if ($accommodation->description)
                        <div class="prose-content destination-prose mt-8">
                            {!! $accommodation->description !!}
                        </div>
                    @endif

                    @if ($accommodation->amenities)
                        <h3 class="mt-12 font-display text-2xl font-semibold text-ink-900">{{ __('Facilities & Experiences') }}</h3>
                        <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                            @foreach ($accommodation->amenities as $amenity)
                                <li class="flex items-center gap-3 rounded-xl bg-white px-4 py-3 text-sm font-medium text-ink-800 ring-1 ring-safari-100">
                                    <span class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-full bg-safari-50 text-safari-600">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>
                                    </span>
                                    {{ $amenity }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <aside class="lg:col-span-4">
                    <div class="space-y-6 lg:sticky lg:top-28">
                        <div class="rounded-2xl bg-espresso-950 p-8 text-white shadow-lg">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Rates & Availability') }}</p>
                            <p class="mt-3 font-display text-2xl font-semibold leading-snug">{{ __('Include :name in your safari', ['name' => $accommodation->name]) }}</p>
                            <p class="mt-3 text-sm leading-relaxed text-white/75">
                                {{ __('Tell us your travel dates and we\'ll check availability, share current rates and build the rest of your itinerary around your stay.') }}
                            </p>
                            <a href="{{ route('plan-safari') }}" class="btn-solid mt-6 w-full">{{ __('Check Availability') }}</a>
                            <a href="{{ \App\Support\ContactNumbers::whatsappUrl(__('Hello, I would like to know more about staying at :name.', ['name' => $accommodation->name])) }}" target="_blank" rel="noopener" class="btn-outline-light mt-3 w-full">{{ __('Chat on WhatsApp') }}</a>
                        </div>

                        @if ($destination)
                            <a href="{{ route('destinations.show', $destination->slug) }}" class="group block rounded-2xl bg-white p-6 ring-1 ring-safari-100 transition hover:shadow-lg">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-600">{{ __('Location') }}</p>
                                <p class="mt-2 font-display text-xl font-semibold text-ink-900 group-hover:text-safari-700">{{ $destination->name }}</p>
                                @if ($destination->tagline)
                                    <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ $destination->tagline }}</p>
                                @endif
                                @if ($destination->best_time_to_visit)
                                    <p class="mt-4 border-t border-safari-100 pt-4 text-sm text-ink-700"><span class="font-semibold text-ink-900">{{ __('Best time to visit:') }}</span> {{ $destination->best_time_to_visit }}</p>
                                @endif
                                <span class="mt-4 inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-wide text-safari-600">
                                    {{ __('Explore :name', ['name' => $destination->name]) }} &rarr;
                                </span>
                            </a>
                        @endif
                    </div>
                </aside>
            </div>
        </section>

        {{-- Safaris that stay in this area --}}
        @if ($relatedTours->isNotEmpty())
            <section class="bg-white py-20">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="eyebrow">{{ __('Signature Journeys') }}</p>
                            <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('Safaris to :name', ['name' => $destination->name]) }}</h2>
                        </div>
                        <a href="{{ route('tours.index') }}" class="btn-outline">{{ __('All Safaris') }}</a>
                    </div>
                    <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($relatedTours as $tour)
                            <x-tour-card :tour="$tour" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Nearby stays --}}
        @if ($nearbyStays->isNotEmpty())
            <section class="py-20">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="eyebrow">{{ __('Also in :name', ['name' => $destination->name]) }}</p>
                            <h2 data-seo-ignore class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('More Places to Stay') }}</h2>
                        </div>
                        <a href="{{ route('accommodation.index') }}" class="btn-outline">{{ __('All Accommodation') }}</a>
                    </div>
                    <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($nearbyStays as $stay)
                            <x-accommodation-card :accommodation="$stay" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <x-cta-banner :title="__('Stay at :name', ['name' => $accommodation->name])">
            {{ __('Ask us about availability, rates, and pairing this stay with the perfect itinerary.') }}
        </x-cta-banner>

        {{-- Lightbox --}}
        @if ($galleryImages->isNotEmpty())
            <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4" role="dialog" aria-modal="true" aria-label="{{ __(':name photo gallery', ['name' => $accommodation->name]) }}" @click.self="open = false">
                <button type="button" @click="open = false" class="absolute right-4 top-4 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-2xl text-white hover:bg-white/20" aria-label="{{ __('Close gallery') }}">&times;</button>
                <button type="button" @click="step(-1)" class="absolute left-4 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="{{ __('Previous photo') }}">&larr;</button>
                <figure class="max-h-full max-w-6xl">
                    <img :src="images[index].src" :alt="images[index].alt" class="max-h-[80vh] w-auto rounded-xl object-contain">
                    <figcaption class="mt-3 text-center text-sm text-white/70"><span x-text="images[index].alt"></span> &middot; <span x-text="(index + 1) + ' / ' + images.length"></span></figcaption>
                </figure>
                <button type="button" @click="step(1)" class="absolute right-4 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="{{ __('Next photo') }}">&rarr;</button>
            </div>
        @endif
    </div>
</x-layout>

@php
    $heroImage = \App\Support\SiteImages::url('migration_hero', 'hero', \App\Models\Tour::query()->where('is_published', true)->whereHas('media', fn ($q) => $q->where('collection_name', 'featured_image'))->orderBy('id')->first()?->getFirstMediaUrl('featured_image', 'hero'));
    $gallery = \App\Support\SiteImages::all('migration_gallery');
@endphp

<section class="relative isolate flex min-h-[70vh] items-end overflow-hidden bg-espresso-950">
    @if ($heroImage)
        <img src="{{ $heroImage }}" alt="{{ __('Great Migration in the Serengeti') }}" class="absolute inset-0 h-full w-full object-cover">
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/40 to-espresso-950/10"></div>

    <div class="relative mx-auto w-full max-w-4xl px-4 pb-20 pt-32 text-center sm:px-6 lg:px-8">
        <p class="eyebrow justify-center text-safari-300">{{ __('The Great Migration') }}</p>
        <h1 class="mt-5 font-display text-4xl font-semibold leading-[1.1] text-white sm:text-5xl lg:text-6xl">
            {{ __('Follow the Greatest Wildlife Movement on Earth') }}
        </h1>
        <p class="mx-auto mt-6 max-w-2xl text-lg text-white/85">
            {{ __('Across the vast plains of the Serengeti, over two million wildebeest, zebra, and gazelle move in a continuous cycle — driven by instinct, survival, and the promise of rain.') }}
        </p>
        <div class="mt-9 flex flex-wrap justify-center gap-4">
            <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Start Planning My Safari') }}</a>
            <a href="{{ \App\Support\ContactNumbers::whatsappUrl() }}" target="_blank" rel="noopener" class="btn-outline-light">{{ __('Speak to a Specialist') }}</a>
        </div>
    </div>
</section>

@include('pages.partials.bespoke-lead')

<section class="mx-auto max-w-3xl px-4 py-16 text-center sm:px-6 lg:px-8">
    <p class="section-kicker">{{ __('More Than a Safari — A Moving Story') }}</p>
    <p class="mt-4 text-lg leading-relaxed text-ink-700">
        {!! __('The Great Migration is not a fixed event. It is a constantly shifting, year-round movement across the Serengeti ecosystem. We design your journey around its rhythm — whether that means calving season in the southern plains, predator-rich central regions, or dramatic river crossings in the north. With expert guides, real-time tracking, and flexible routing, you are never simply observing — you are <em>in it</em>.') !!}
    </p>
</section>

<section class="bg-safari-50 py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <p class="eyebrow justify-center">{{ __('Precision, Access, and Timing') }}</p>
            <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('What Makes This Exceptional') }}</h2>
        </div>
        <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['title' => __('Strategic Camp Positioning'), 'text' => __('Stay in camps located exactly where the migration is expected — not where it was.'), 'icon' => 'map'],
                ['title' => __('Expert-Led Tracking'), 'text' => __('Guides read movement patterns, weather, and terrain to anticipate wildlife behavior.'), 'icon' => 'eye'],
                ['title' => __('Private Game Drives'), 'text' => __('No fixed schedules. No compromises. Only your pace.'), 'icon' => 'arrow-path'],
                ['title' => __('Seasonal Intelligence'), 'text' => __('Every itinerary is built around the best possible sightings at that time of year.'), 'icon' => 'calendar'],
            ] as $feature)
                <div class="rounded-2xl bg-white p-7 shadow-sm ring-1 ring-safari-100">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-safari-100 text-safari-700">
                        <x-feature-icon :name="$feature['icon']" class="h-6 w-6" />
                    </div>
                    <h3 class="mt-5 font-display text-lg font-semibold text-ink-900">{{ $feature['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink-700">{{ $feature['text'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

@if ($gallery->isNotEmpty())
    <section class="bg-white py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <p class="eyebrow justify-center">{{ __('Moments That Define the Migration') }}</p>
                <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('Key Moments You May Witness') }}</h2>
            </div>
            <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-4">
                @foreach ($gallery->take(8) as $media)
                    <div class="aspect-square overflow-hidden rounded-xl bg-safari-100">
                        <img src="{{ $media->getUrl('card') }}" alt="{{ __('Great Migration moment') }}" loading="lazy" class="h-full w-full object-cover">
                    </div>
                @endforeach
            </div>
            <div class="mx-auto mt-12 grid max-w-4xl gap-4 sm:grid-cols-2">
                @foreach ([
                    __('River crossings where thousands surge through crocodile-filled waters'),
                    __('Predator-prey interactions on open plains'),
                    __('The calving season, where new life begins — and predators follow'),
                    __('Endless columns of wildebeest stretching beyond the horizon'),
                ] as $moment)
                    <div class="flex items-start gap-3">
                        <x-check-icon class="mt-0.5 h-5 w-5 flex-shrink-0 text-safari-600" />
                        <span class="text-ink-700">{{ $moment }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif

<section class="bg-espresso-950 py-24">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <div class="text-center">
            <p class="eyebrow justify-center text-safari-300">{{ __('Timing Your Journey') }}</p>
            <h2 class="mt-2 font-display text-3xl font-semibold text-white sm:text-4xl">{{ __('When to Go') }}</h2>
            <p class="mx-auto mt-4 max-w-2xl text-white/75">
                {{ __('The migration moves throughout the year, and each period offers a different perspective.') }}
            </p>
        </div>
        <div class="mt-14 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['period' => __('December – March'), 'text' => __('Calving season in the southern Serengeti — high predator activity.')],
                ['period' => __('April – June'), 'text' => __('Movement through central corridors, quieter and dramatic.')],
                ['period' => __('July – October'), 'text' => __('River crossings in the north — the most iconic scenes.')],
                ['period' => __('November'), 'text' => __('Transition period as herds move south again.')],
            ] as $season)
                <div class="border-t-2 border-safari-400 pt-4">
                    <p class="font-display text-lg font-semibold text-white">{{ $season['period'] }}</p>
                    <p class="mt-2 text-sm leading-relaxed text-white/70">{{ $season['text'] }}</p>
                </div>
            @endforeach
        </div>
        <p class="mx-auto mt-12 max-w-xl text-center font-display text-lg italic text-safari-300">
            {{ __('“We guide you to the right region at the right time — always.”') }}
        </p>
    </div>
</section>

<section class="mx-auto max-w-3xl px-4 py-16 text-center sm:px-6 lg:px-8">
    <p class="section-kicker">{{ __('A Journey Built, Not Booked') }}</p>
    <p class="mt-4 text-lg leading-relaxed text-ink-700">
        {{ __('Your migration safari is fully tailored — from the camps you stay in to the pace of each day. Combine it with a balloon safari, cultural encounters, or a private beach escape in Zanzibar. Every element is curated to create a seamless, deeply personal journey.') }}
    </p>
</section>

<x-cta-banner :title="__('Plan Your Great Migration Safari')" :button-text="__('Start Planning My Safari')">
    {{ __('Speak with our safari specialists to design a migration experience timed perfectly to your travel dates and interests.') }}
</x-cta-banner>

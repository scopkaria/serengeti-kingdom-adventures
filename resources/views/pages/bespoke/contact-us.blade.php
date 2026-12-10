@php
    $contactHeroImage = \App\Support\SiteImages::url('contact_hero', 'hero', \App\Models\Tour::query()->where('is_published', true)->whereHas('media', fn ($q) => $q->where('collection_name', 'featured_image'))->orderBy('id')->first()?->getFirstMediaUrl('featured_image', 'hero'));

    $numbers = \App\Support\ContactNumbers::all();
    $primary = $numbers[0] ?? null;
    $email = \App\Models\Setting::get('contact_email', 'info@serengetikingdomadventures.com');
    $address = \App\Models\Setting::get('address', __('Arusha, Tanzania'));

    $featuredDestinations = \App\Models\Destination::where('is_published', true)
        ->whereIn('slug', [
            'serengeti-national-park', 'ngorongoro-crater', 'zanzibar', 'mountain-kilimanjaro',
            'tarangire-national-park', 'lake-manyara-national-park', 'arusha',
        ])
        ->get();
@endphp

<section class="relative isolate flex min-h-[55vh] items-end overflow-hidden bg-espresso-950">
    @if ($contactHeroImage)
        <img src="{{ $contactHeroImage }}" alt="{{ __('Plan your Tanzania safari') }}" class="absolute inset-0 h-full w-full object-cover">
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/40 to-espresso-950/10"></div>

    <div class="relative mx-auto w-full max-w-4xl px-4 pb-16 pt-32 text-center sm:px-6 lg:px-8">
        <p class="eyebrow justify-center text-safari-300">{{ __('Get In Touch') }}</p>
        <h1 class="mt-5 font-display text-4xl font-semibold leading-[1.1] text-white sm:text-5xl lg:text-6xl">
            {{ __('Let’s Start Planning Your Safari') }}
        </h1>
        <p class="mx-auto mt-6 max-w-2xl text-lg text-white/85">
            {{ __('Whether you’re dreaming of a classic safari in the Serengeti, a summit push on Kilimanjaro, or a beach escape in Zanzibar, we’re here to craft an experience tailored entirely to you.') }}
        </p>
        <div class="mt-9 flex flex-wrap justify-center gap-4">
            <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Plan Your Safari') }}</a>
            @if ($primary)
                <a href="{{ $primary['tel'] }}" class="btn-outline-light"><x-flag :code="$primary['flag']" /> {{ __('Call :number', ['number' => $primary['number']]) }}</a>
            @endif
        </div>
    </div>
</section>

@include('pages.partials.bespoke-lead')

<section class="bg-white py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-6 sm:grid-cols-3">
            <a href="mailto:{{ $email }}" class="group rounded-2xl bg-safari-50 p-8 text-center shadow-sm ring-1 ring-safari-100 transition hover:shadow-lg">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white text-safari-700 shadow-sm">
                    <x-feature-icon name="envelope" class="h-6 w-6" />
                </div>
                <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-safari-600">{{ __('Email') }}</p>
                <p class="mt-1 font-display text-lg text-ink-900 group-hover:text-safari-700">{{ $email }}</p>
            </a>
            <div class="rounded-2xl bg-white p-8 text-center shadow-sm ring-2 ring-safari-300">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-safari-50 text-safari-700 shadow-sm">
                    <x-feature-icon name="phone" class="h-6 w-6" />
                </div>
                <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-safari-600">{{ __('Phone / WhatsApp') }}</p>
                <div class="mt-3 space-y-3">
                    @foreach ($numbers as $number)
                        <a href="{{ $number['tel'] }}" class="block">
                            <span class="flex items-center justify-center gap-2 font-display {{ $loop->first ? 'text-xl text-ink-900' : 'text-base text-ink-700' }} hover:text-safari-700">
                                <x-flag :code="$number['flag']" /> {{ $number['number'] }}
                            </span>
                            <span class="mt-0.5 block text-xs text-ink-500">{{ $number['caption'] }}</span>
                        </a>
                    @endforeach
                </div>
                <a href="{{ \App\Support\ContactNumbers::whatsappUrl() }}" target="_blank" rel="noopener" class="mt-5 inline-flex items-center justify-center rounded-sm bg-[#25D366] px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-white">{{ __('Chat on WhatsApp') }}</a>
            </div>
            <div class="rounded-2xl bg-safari-50 p-8 text-center shadow-sm ring-1 ring-safari-100">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white text-safari-700 shadow-sm">
                    <x-feature-icon name="map-pin" class="h-6 w-6" />
                </div>
                <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-safari-600">{{ __('Office') }}</p>
                <p class="mt-1 font-display text-lg text-ink-900">{{ $address }}</p>
            </div>
        </div>
        <p class="mx-auto mt-10 max-w-2xl text-center text-sm text-ink-600">
            {{ __('Our dedicated team of safari specialists brings deep local knowledge, years of guiding experience, and a passion for creating unforgettable journeys.') }} <em>{{ __('We typically respond within 24 hours.') }}</em>
        </p>
    </div>
</section>

@if ($featuredDestinations->isNotEmpty())
    <section class="bg-safari-50 py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="eyebrow justify-center">{{ __('Where We Go') }}</p>
                <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('Our Safari Destinations') }}</h2>
                <p class="mt-3 text-ink-700">
                    {{ __('Discover Tanzania’s most iconic landscapes — from vast savannahs teeming with wildlife to dramatic volcanic craters and pristine tropical shores.') }}
                </p>
            </div>
            <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($featuredDestinations as $destination)
                    <x-destination-card :destination="$destination" />
                @endforeach
            </div>
            <p class="mt-8 text-center text-sm text-ink-600">{{ __('All journeys are privately guided and tailor-made.') }}</p>
        </div>
    </section>
@endif

<x-cta-banner :title="__('Start Planning Your Safari')" :button-text="__('Plan Your Safari')">
    {{ __('Tell us your travel dates and dream destinations — our team will build a tailor-made itinerary within 24 hours.') }}
</x-cta-banner>

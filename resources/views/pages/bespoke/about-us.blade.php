@php
    $aboutHeroImage = \App\Support\SiteImages::url('about_hero', 'hero', \App\Models\Tour::query()->where('is_published', true)->whereHas('media', fn ($q) => $q->where('collection_name', 'featured_image'))->orderBy('id')->first()?->getFirstMediaUrl('featured_image', 'hero'));
    $aboutSplitImage = \App\Support\SiteImages::url('about_split', 'hero', \App\Models\Tour::query()->where('is_published', true)->whereHas('media', fn ($q) => $q->where('collection_name', 'featured_image'))->orderBy('id')->skip(1)->first()?->getFirstMediaUrl('featured_image', 'hero'));
    $hasTeam = \App\Models\TeamMember::where('is_published', true)->exists();
@endphp

<section class="relative isolate flex min-h-[60vh] items-end overflow-hidden bg-espresso-950">
    @if ($aboutHeroImage)
        <img src="{{ $aboutHeroImage }}" alt="{{ __('Lions on the Serengeti plains with Serengeti Kingdom Adventures') }}" class="absolute inset-0 h-full w-full object-cover">
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/40 to-espresso-950/10"></div>

    <div class="relative mx-auto w-full max-w-4xl px-4 pb-16 pt-32 text-center sm:px-6 lg:px-8">
        <p class="eyebrow justify-center text-safari-300">{{ __('Our Story') }}</p>
        <h1 class="mt-5 font-display text-4xl font-semibold leading-[1.1] text-white sm:text-5xl lg:text-6xl">
            {{ __('Born in the Kingdom of the Wild') }}
        </h1>
        <p class="mx-auto mt-6 max-w-2xl text-lg text-white/85">
            {{ __('A Tanzanian safari company from Arusha, sharing the Serengeti, Kilimanjaro and Zanzibar with travellers from around the world.') }}
        </p>
        <div class="mt-9 flex flex-wrap justify-center gap-4">
            @if ($hasTeam)
                <a href="#team" class="btn-solid">{{ __('Meet the Team') }}</a>
            @endif
            <a href="{{ route('plan-safari') }}" class="{{ $hasTeam ? 'btn-outline-light' : 'btn-solid' }}">{{ __('Plan Your Safari') }}</a>
        </div>
    </div>
</section>

@include('pages.partials.bespoke-lead')

<x-split-section :image="$aboutSplitImage" :alt="__('A private game drive in northern Tanzania')" :eyebrow="__('Who We Are')">
    <h2 class="font-display text-3xl font-semibold text-ink-900 sm:text-4xl">
        {{ __('Why “Kingdom”?') }}
    </h2>
    <p class="mt-5 text-ink-700 leading-relaxed">
        {{ __('Our logo shows two lions on a rock under the moon, one reaching down to help the other up. To us, that is what a good safari company does: it knows the land, it looks after its people and it helps every guest reach the top, whether that is the rim of the Ngorongoro Crater or Uhuru Peak.') }}
    </p>
    <p class="mt-4 text-ink-700 leading-relaxed">
        {{ __('The Serengeti is the lion’s kingdom, and northern Tanzania is our home. We are a local team of planners, guides, drivers and cooks who run every trip ourselves, from the airport pick-up to the last sundowner.') }}
    </p>
    <p class="mt-4 section-kicker">{{ __('We plan private trips for:') }}</p>
    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
        @foreach ([
            __('Couples and honeymooners'),
            __('Families with children'),
            __('Solo travellers'),
            __('Friends and small groups'),
            __('Photographers and birders'),
            __('Kilimanjaro climbers'),
        ] as $item)
            <li class="flex items-start gap-3 text-ink-700">
                <x-check-icon class="mt-0.5 h-5 w-5 flex-shrink-0 text-safari-600" />
                <span>{{ $item }}</span>
            </li>
        @endforeach
    </ul>
    <p class="mt-5 text-ink-700 leading-relaxed">
        {{ __('Whether you have three days or three weeks, a lodge budget or a tented-camp dream, we build the trip around you and send you a clear, itemised quote.') }}
    </p>
</x-split-section>

<section class="bg-espresso-950 py-24">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-12 sm:grid-cols-2">
            <div>
                <div class="flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-safari-300">
                    <x-feature-icon name="map" class="h-5 w-5" />
                </div>
                <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-safari-300">{{ __('How We Travel') }}</p>
                <h2 class="mt-2 font-display text-2xl font-semibold text-white">{{ __('Your Safari, Your Pace') }}</h2>
                <p class="mt-4 text-white/75 leading-relaxed">
                    {{ __('Every Serengeti Kingdom safari is private. You have your own 4x4 safari vehicle with a pop-up roof and your own guide, so you decide when to leave in the morning and how long to stay with a sighting.') }}
                </p>
                <ul class="mt-4 space-y-3">
                    @foreach ([
                        __('Private 4x4 vehicle with a pop-up roof'),
                        __('English-speaking professional driver-guide'),
                        __('Bottled water, binoculars and a cool box on board'),
                        __('Airport pick-up and drop-off included'),
                    ] as $item)
                        <li class="flex items-start gap-3 text-white/85">
                            <x-check-icon class="mt-0.5 h-5 w-5 flex-shrink-0 text-safari-300" />
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div>
                <div class="flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-safari-300">
                    <x-feature-icon name="globe-alt" class="h-5 w-5" />
                </div>
                <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-safari-300">{{ __('Responsible Travel') }}</p>
                <h2 class="mt-2 font-display text-2xl font-semibold text-white">{{ __('Protecting the Kingdom') }}</h2>
                <p class="mt-4 text-white/75 leading-relaxed">
                    {{ __('The wildlife we share with our guests is the reason we exist, so we travel in a way that respects it:') }}
                </p>
                <ul class="mt-4 space-y-3">
                    @foreach ([
                        __('Park rules followed: no off-road driving or crowding animals'),
                        __('Local staff, fairly paid, and locally owned lodges where possible'),
                        __('Respectful, guest-paid visits to Maasai and other communities'),
                        __('Less plastic: refillable water on every trip'),
                    ] as $item)
                        <li class="flex items-start gap-3 text-white/85">
                            <x-check-icon class="mt-0.5 h-5 w-5 flex-shrink-0 text-safari-300" />
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>

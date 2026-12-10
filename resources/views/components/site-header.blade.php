@php
    use App\Models\AddOn;
    use App\Models\BikeRide;
    use App\Models\Culture;
    use App\Models\Destination;
    use App\Models\Mountain;
    use App\Models\Page;
    use App\Models\Tour;
    use App\Support\PracticalInfo;
    use Illuminate\Support\Str;

    $publishedPages = Page::query()->where('is_published', true)->pluck('slug')->all();
    $page = fn (string $slug) => in_array($slug, $publishedPages, true) ? route('pages.show', $slug) : null;

    // Packages, grouped as in the menu, with their days and price for the link captions.
    $tours = Tour::query()->where('is_published', true)->orderByDesc('is_new')->orderBy('duration_days')
        ->get(['id', 'name', 'slug', 'type', 'duration_days', 'price_from', 'price_to', 'is_new']);
    $tourLink = fn (Tour $tour) => [
        'label' => $tour->name,
        'url' => route(match ($tour->type) { 'trekking' => 'trekking.show', 'zanzibar' => 'zanzibar.show', default => 'tours.show' }, $tour->slug),
        'meta' => implode(' · ', array_filter([
            $tour->duration_days ? __(':count Days', ['count' => $tour->duration_days]) : null,
            $tour->priceLabel() ? __('From :price', ['price' => Str::before($tour->priceLabel(), ' ')]) : null,
        ])),
        'new' => $tour->is_new,
    ];
    $toursOf = fn (array $types) => $tours->filter(fn (Tour $tour) => in_array($tour->type, $types, true))->map($tourLink)->values()->all();

    $destinations = Destination::query()->where('is_published', true)->get(['name', 'slug', 'is_featured'])
        ->sortBy(fn ($destination) => [! $destination->is_featured, Str::lower(Str::ascii($destination->name))])
        ->map(fn ($destination) => ['label' => $destination->name, 'url' => route('destinations.show', $destination->slug)])->values()->all();

    $mountains = Mountain::query()->where('is_published', true)->with('publishedRoutes:id,mountain_id,name,slug,sort_order')->orderBy('sort_order')->get(['id', 'name', 'slug', 'elevation_m']);
    $kilimanjaro = $mountains->firstWhere('slug', 'kilimanjaro');

    $lodges = \App\Models\Accommodation::query()->where('is_published', true)->with('destination:id,name')->orderBy('id')->limit(10)->get(['id', 'name', 'slug', 'destination_id'])
        ->map(fn ($lodge) => ['label' => $lodge->name, 'url' => route('accommodation.show', $lodge->slug), 'meta' => $lodge->destination?->name])->all();

    $rides = BikeRide::published();
    $addOns = AddOn::published();
    $cultures = Culture::published();
    $practicalPages = PracticalInfo::pages();

    // The menu: each item opens a panel of topics; each topic has a short text, its links and a link to see everything.
    $menu = array_values(array_filter([
        [
            'key' => 'safaris',
            'label' => __('Safaris'),
            'active' => request()->routeIs('tours.*', 'destinations.*', 'accommodation.*'),
            'topics' => array_values(array_filter([
                ['label' => __('Safari Tours'), 'text' => __('Private wildlife safaris through the Serengeti, Ngorongoro, Tarangire and beyond, each one tailored to you.'), 'links' => $toursOf(['safari', 'combo']), 'all' => [__('All safari tours'), route('tours.index')]],
                ['label' => __('Destinations'), 'text' => __('The national parks and wild places of northern Tanzania, and the peoples who live there.'), 'links' => $destinations, 'columns' => 2, 'all' => [__('All destinations'), route('destinations.index')]],
                $page('great-migration-safari-in-tanzania') ? ['label' => __('Great Migration'), 'text' => __('Follow the wildebeest herds across the Serengeti month by month, from the calving season to the river crossings.'), 'links' => [], 'all' => [__('Plan a migration safari'), $page('great-migration-safari-in-tanzania')]] : null,
                $page('tanzania-safari-experiences') ? ['label' => __('Safari Experiences'), 'text' => __('Balloon flights, walking safaris, night drives, fly-in safaris and cultural encounters.'), 'links' => [], 'all' => [__('See the experiences'), $page('tanzania-safari-experiences')]] : null,
                ['label' => __('Where You Stay'), 'text' => __('Hand-picked lodges and tented camps, chosen for their setting, comfort and service.'), 'links' => $lodges, 'columns' => 2, 'all' => [__('All accommodation'), route('accommodation.index')]],
            ])),
        ],
        [
            'key' => 'kilimanjaro',
            'label' => __('Kilimanjaro'),
            'active' => request()->routeIs('trekking.*', 'mountains.*', 'packing-list'),
            'topics' => array_values(array_filter([
                ['label' => __('Kilimanjaro Climbs'), 'text' => __('Guided climbs to Uhuru Peak, the Roof of Africa, with our own mountain crew.'), 'links' => $toursOf(['trekking']), 'all' => [__('All Kilimanjaro climbs'), route('trekking.index')]],
                $kilimanjaro ? ['label' => __('Kilimanjaro Routes'), 'text' => __('Every route to the summit compared, with maps, camps and altitude profiles.'), 'links' => $kilimanjaro->publishedRoutes->map(fn ($route) => ['label' => $route->name, 'url' => route('mountains.routes.show', [$kilimanjaro->slug, $route->slug])])->all(), 'columns' => 2, 'all' => [__('Climbing Kilimanjaro'), route('mountains.show', $kilimanjaro->slug)]] : null,
                ['label' => __('Packing List'), 'badge' => __('Free PDF'), 'text' => __('Everything to pack for Kilimanjaro, item by item, with the summit-night outfit, gear hire in Arusha and a free printable PDF.'), 'links' => [
                    ['label' => __('The complete packing list'), 'url' => route('packing-list').'#checklist'],
                    ['label' => __('Summit night: what to wear'), 'url' => route('packing-list').'#summit-night'],
                    ['label' => __('Rent or bring?'), 'url' => route('packing-list').'#rent-or-bring'],
                    ['label' => __('Get the free PDF'), 'url' => route('packing-list').'#free-guide', 'badge' => __('Free PDF')],
                ], 'all' => [__('See the packing list'), route('packing-list')]],
                $mountains->count() > 1 ? ['label' => __('Other Mountains'), 'text' => __('Quieter climbs with big views: Mount Meru, the active volcano Ol Doinyo Lengai and Mount Hanang.'), 'links' => $mountains->reject(fn ($mountain) => $mountain->is($kilimanjaro))->map(fn ($mountain) => ['label' => $mountain->name, 'url' => route('mountains.show', $mountain->slug), 'meta' => $mountain->elevation_m ? \App\Support\Altitude::number($mountain->elevation_m).' m' : null])->values()->all(), 'all' => [__('All mountains'), route('mountains.index')]] : null,
            ])),
        ],
        [
            'key' => 'zanzibar',
            'label' => __('Zanzibar'),
            'active' => request()->routeIs('zanzibar.*'),
            'topics' => array_values(array_filter([
                ['label' => __('Zanzibar Holidays'), 'text' => __('White-sand beaches and Stone Town, on their own or after the bush.'), 'links' => $toursOf(['zanzibar']), 'all' => [__('All Zanzibar holidays'), route('zanzibar.index')]],
                $page('about-zanzibar') ? ['label' => __('Zanzibar Guide'), 'text' => __('Beaches, spice farms, Stone Town and the ocean: everything to know before you go.'), 'links' => [], 'all' => [__('Read the guide'), $page('about-zanzibar')]] : null,
            ])),
        ],
        [
            'key' => 'experiences',
            'label' => __('Experiences'),
            'active' => request()->routeIs('cycling.*', 'add-ons.*', 'culture.*'),
            'topics' => array_values(array_filter([
                $rides->isNotEmpty() ? ['label' => __('Bike Rides'), 'text' => __('Guided bike rides to add to any trip, :price per person.', ['price' => '$'.number_format(BikeRide::addOnPrice())]), 'links' => $rides->map(fn ($ride) => ['label' => $ride->name, 'url' => route('cycling.show', $ride->slug), 'meta' => $ride->rideDistanceLabel(), 'new' => $ride->is_new])->all(), 'all' => [__('All bike rides'), route('cycling.index')]] : null,
                $addOns->isNotEmpty() ? ['label' => __('Add-ons'), 'text' => __('Extras for any safari, climb or beach holiday, ticked when you request your trip.'), 'links' => $addOns->map(fn ($addOn) => ['label' => $addOn->name, 'url' => route('add-ons.show', $addOn->slug), 'meta' => $addOn->priceLabel() ? __(':price per person', ['price' => $addOn->priceLabel()]) : __('Price on request'), 'new' => $addOn->is_new])->all(), 'all' => [__('All add-ons'), route('add-ons.index')]] : null,
                $cultures->isNotEmpty() ? ['label' => __('Cultures of Tanzania'), 'text' => __('Meet the Maasai, the Datoga and the Hadzabe on your safari.'), 'links' => $cultures->map(fn ($culture) => ['label' => $culture->name, 'url' => route('culture.show', $culture->slug)])->all(), 'all' => [__('Cultures of Tanzania'), route('culture.index')]] : null,
            ])),
        ],
        [
            'key' => 'about',
            'label' => __('About'),
            'active' => request()->routeIs('pages.*', 'blog.*', 'resources.*'),
            'topics' => array_values(array_filter([
                ['label' => __('About Us'), 'text' => __('A Tanzanian safari company based in Arusha, guiding travellers through the wild kingdom of the north.'), 'links' => array_values(array_filter([
                    $page('about-us') ? ['label' => __('Our Story'), 'url' => $page('about-us')] : null,
                    $page('premium-touches') ? ['label' => __('Premium Touches'), 'url' => $page('premium-touches')] : null,
                    $page('charity') ? ['label' => __('Charity & Impact'), 'url' => $page('charity')] : null,
                    $page('frequently-asked-questions') ? ['label' => __('FAQs'), 'url' => $page('frequently-asked-questions')] : null,
                    $page('contact-us') ? ['label' => __('Contact Us'), 'url' => $page('contact-us')] : null,
                ])), 'all' => $page('about-us') ? [__('About Serengeti Kingdom Adventures'), $page('about-us')] : null],
                $practicalPages->isNotEmpty() ? ['label' => __('Practical Info'), 'text' => __('Visas, health, money, packing and the best time to visit.'), 'links' => $practicalPages->map(fn ($practical) => ['label' => $practical->title, 'url' => route('pages.show', $practical->slug)])->values()->all(), 'columns' => 2, 'all' => $page(PracticalInfo::HUB) ? [__('All practical info'), $page(PracticalInfo::HUB)] : null] : null,
                ['label' => __('Blog'), 'text' => __('Stories, advice and the best time to see it all, from our team in Tanzania.'), 'links' => [], 'all' => [__('Read the blog'), route('blog.index')]],
                ['label' => __('Resources'), 'text' => __('Our logos, photos, videos and brochures, free to download when you subscribe.'), 'links' => [], 'all' => [__('Browse the media kit'), route('resources.index')]],
            ])),
        ],
    ], fn ($item) => $item['topics'] !== []));

    // US number first (Operations Manager, call or WhatsApp), then the Tanzania office.
    $numbers = \App\Support\ContactNumbers::all();
    $primary = $numbers[0] ?? null;
    $whatsappUrl = \App\Support\ContactNumbers::whatsappUrl();
    $telUrl = $primary['tel'] ?? null;
    $email = \App\Models\Setting::get('contact_email');
    $logoUrl = \App\Models\Setting::logoUrl();

    // Language switcher: this page in every language (falls back to each language's homepage).
    $locales = \App\Support\Locales::all();
    $localeUrls = \App\Support\Locales::alternates();
    $currentLocale = app()->getLocale();
    $localeUrl = fn (string $code) => $localeUrls[$code] ?? route('home', ['locale' => $code]);

    $chevron = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5 transition duration-300" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>';
@endphp

{{-- Top ribbon: the US number leads (call or WhatsApp). Sits above the sticky bar and simply scrolls away. --}}
<div class="bg-espresso-950 text-safari-200">
    <div class="flex w-full items-center justify-between gap-4 px-4 py-2 text-[13px] sm:px-6 lg:px-10 2xl:px-16">
        @if ($primary)
            <div class="flex min-w-0 items-center gap-2.5">
                <x-flag :code="$primary['flag']" />
                <p class="min-w-0 truncate">
                    @if ($primary['name'])
                        <span class="hidden md:inline">{{ __('Speak with :name', ['name' => $primary['name'].($primary['role'] ? ', '.__($primary['role']) : '')]) }}: </span>
                    @endif
                    <a href="{{ $primary['tel'] }}" class="font-semibold text-white hover:text-safari-200">{{ $primary['number'] }}</a>
                </p>
                @if ($primary['whatsapp'])
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex flex-shrink-0 items-center gap-1.5 rounded-sm bg-[#25D366] px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-white transition hover:bg-[#1ebe5a]">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        <span class="hidden sm:inline">{{ __('Call or') }} </span>{{ __('WhatsApp') }}
                    </a>
                @endif
            </div>
        @endif
        <div class="hidden flex-shrink-0 items-center divide-x divide-white/15 lg:flex">
            <x-social-links size="sm" class="pr-4" />
            @foreach (array_slice($numbers, 1) as $number)
                <a href="{{ $number['tel'] }}" class="flex items-center gap-2 px-4 transition hover:text-white">
                    <x-flag :code="$number['flag']" />
                    {{ $number['number'] }}
                </a>
            @endforeach
            <a href="{{ route('pages.show', 'contact-us') }}" class="px-4 transition hover:text-white">{{ __('Contact Us') }}</a>
            <div class="group relative pl-4">
                <button type="button" class="flex items-center gap-1.5 font-semibold uppercase tracking-wide transition hover:text-white" aria-haspopup="true" aria-label="{{ __('Choose language') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" /></svg>
                    {{ strtoupper($currentLocale) }}
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3 w-3"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                </button>
                <div class="invisible absolute right-0 top-full z-50 w-40 pt-2 opacity-0 transition duration-200 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                    <div class="rounded-xl bg-white p-1.5 text-ink-800 shadow-2xl ring-1 ring-safari-100">
                        @foreach ($locales as $code => $locale)
                            <a href="{{ $localeUrl($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-sm transition hover:bg-safari-50 {{ $code === $currentLocale ? 'font-semibold text-safari-700' : '' }}" @if ($code === $currentLocale) aria-current="true" @endif>
                                {{ $locale['name'] }}
                                <span class="text-[11px] uppercase text-ink-500">{{ $code }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<header
    x-data="{
        mobileOpen: false,
        scrolled: false,
        section: null,
        open: null,
        topic: 0,
        closeTimer: null,
        show(key) { clearTimeout(this.closeTimer); if (this.open !== key) { this.open = key; this.topic = 0; } },
        hide() { clearTimeout(this.closeTimer); this.closeTimer = setTimeout(() => this.open = null, 150); },
    }"
    x-init="scrolled = window.scrollY > 10"
    @scroll.window.throttle.50ms="scrolled = window.scrollY > 10"
    @keydown.escape.window="mobileOpen = false; open = null"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', mobileOpen)"
    class="sticky top-0 z-40"
>
    {{-- Main bar --}}
    <div class="relative border-b border-safari-100 bg-white/95 backdrop-blur transition-shadow duration-300" :class="scrolled && 'shadow-md'" @mouseleave="hide()">
        <div class="flex w-full items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8 2xl:px-16">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center font-display text-base font-semibold uppercase tracking-[0.18em] text-ink-900 sm:text-xl" aria-label="{{ __('Serengeti Kingdom Adventures home') }}">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ __('Serengeti Kingdom Adventures') }}" class="h-11 w-auto sm:h-14 xl:h-16">
                @else
                    <span class="truncate">{{ __('Serengeti Kingdom Adventures') }}</span>
                @endif
            </a>

            {{-- Desktop navigation: each item opens a full-width panel of topics. --}}
            <nav class="hidden min-w-0 items-center lg:flex" aria-label="{{ __('Main') }}">
                @foreach ($menu as $item)
                    <button
                        type="button"
                        @mouseenter="show('{{ $item['key'] }}')"
                        @click="open === '{{ $item['key'] }}' ? open = null : show('{{ $item['key'] }}')"
                        :aria-expanded="(open === '{{ $item['key'] }}').toString()"
                        aria-controls="menu-{{ $item['key'] }}"
                        @if ($item['active']) data-active @endif
                        class="relative flex items-center gap-1 whitespace-nowrap px-2 py-2 text-[12px] font-semibold uppercase tracking-[0.06em] transition after:absolute after:inset-x-2 xl:gap-1.5 xl:text-[13px] xl:tracking-[0.1em] after:-bottom-0.5 after:h-0.5 after:origin-left after:rounded-full after:bg-safari-600 after:transition after:duration-300 xl:px-4 xl:after:inset-x-4 {{ $item['active'] ? 'text-safari-700 after:scale-x-100' : 'text-ink-800 after:scale-x-0 hover:text-safari-700' }}"
                        :class="open === '{{ $item['key'] }}' && 'text-safari-700 after:scale-x-100'"
                    >
                        {{ $item['label'] }} {!! $chevron !!}
                    </button>
                @endforeach
            </nav>

            <div class="flex flex-shrink-0 items-center gap-2 lg:ml-3">
                <button type="button" @click="$dispatch('open-search')" class="flex h-11 w-11 items-center justify-center rounded-full bg-safari-50 text-safari-700 transition hover:bg-safari-100 lg:bg-transparent lg:hover:bg-safari-50" aria-label="{{ __('Search the website') }}" title="{{ __('Search') }} ( / )">
                    <x-feature-icon name="magnifying-glass" class="h-5 w-5 lg:h-6 lg:w-6" />
                </button>
                {{-- Wishlist: the count is filled in by resources/js/wishlist.js (pages may be cached). --}}
                <span hidden data-wishlist-config data-state-url="{{ route('wishlist.state') }}" data-toggle-url="{{ route('wishlist.toggle', ['tour' => 0]) }}" data-sign-in-url="{{ route('wishlist.show') }}"></span>
                <a href="{{ route('wishlist.show') }}" class="relative hidden h-11 w-11 items-center justify-center rounded-full text-safari-700 transition hover:bg-safari-50 lg:flex {{ request()->routeIs('wishlist.*') ? 'bg-safari-50' : '' }}" aria-label="{{ __('Your Wishlist') }}">
                    <x-feature-icon name="heart" class="h-6 w-6" />
                    <span hidden data-wishlist-count class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#b8432f] px-1 text-[11px] font-semibold text-white"></span>
                </a>
                <a href="{{ route('plan-safari') }}" class="btn-solid hidden whitespace-nowrap px-4 py-3 text-[12px] lg:inline-flex xl:px-6 xl:py-3.5 xl:text-[13px]">{{ __('Plan Your Safari') }}</a>

                {{-- Mobile quick actions --}}
                <a href="{{ $telUrl }}" class="hidden h-11 w-11 items-center justify-center rounded-full bg-safari-50 text-safari-700 sm:flex lg:hidden" aria-label="Call us on {{ $primary['number'] ?? '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5"><path fill-rule="evenodd" d="M2 3.5A1.5 1.5 0 013.5 2h1.148a1.5 1.5 0 011.465 1.175l.513 2.31a1.5 1.5 0 01-1.024 1.743l-1.33.443a11.026 11.026 0 006.064 6.064l.443-1.33a1.5 1.5 0 011.743-1.024l2.31.513A1.5 1.5 0 0118 13.352V14.5a1.5 1.5 0 01-1.5 1.5H15C8.096 16 2.5 10.404 2.5 3.5V3.5z" clip-rule="evenodd" /></svg>
                </a>
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="flex h-11 w-11 items-center justify-center rounded-full bg-[#25D366] text-white lg:hidden" aria-label="{{ __('Chat on WhatsApp') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                </a>
                <button
                    type="button"
                    @click="mobileOpen = true"
                    class="flex h-11 w-11 items-center justify-center rounded-full bg-espresso-950 text-white lg:hidden"
                    aria-label="{{ __('Open menu') }}"
                    :aria-expanded="mobileOpen"
                    aria-controls="mobile-menu"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M9.75 17.25h10.5" /></svg>
                </button>
            </div>
        </div>

        {{-- Desktop panels: as wide as the bar itself, so they can never widen the page. --}}
        @foreach ($menu as $item)
            <div
                id="menu-{{ $item['key'] }}"
                x-show="open === '{{ $item['key'] }}'"
                x-cloak
                x-transition:enter="transition duration-150 ease-out"
                x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                @mouseenter="show('{{ $item['key'] }}')"
                class="absolute inset-x-0 top-full hidden border-t border-safari-100 bg-white shadow-2xl lg:block"
                data-menu-panel="{{ $item['key'] }}"
            >
                <div class="mx-auto grid max-w-7xl grid-cols-12 gap-8 px-8 py-8">
                    {{-- Topics --}}
                    <ul class="col-span-3 space-y-1 border-r border-safari-100 pr-6">
                        @foreach ($item['topics'] as $index => $topic)
                            <li>
                                <button
                                    type="button"
                                    @mouseenter="topic = {{ $index }}"
                                    @focus="topic = {{ $index }}"
                                    @click="topic = {{ $index }}"
                                    class="flex w-full items-center justify-between rounded-lg px-4 py-3 text-left font-display text-[17px] transition"
                                    :class="topic === {{ $index }} ? 'bg-safari-50 text-safari-700' : 'text-ink-900 hover:bg-safari-50'"
                                >
                                    <span class="flex items-center gap-2">
                                        {{ $topic['label'] }}
                                        @if (! empty($topic['badge']))<x-pdf-badge>{{ $topic['badge'] }}</x-pdf-badge>@endif
                                    </span>
                                    <span aria-hidden="true" class="text-safari-500">&rsaquo;</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>

                    {{-- The topic in view --}}
                    <div class="col-span-6 min-w-0">
                        @foreach ($item['topics'] as $index => $topic)
                            <div x-show="topic === {{ $index }}" @if ($index > 0) x-cloak @endif>
                                <p class="font-display text-2xl text-ink-900">{{ $topic['label'] }}</p>
                                <p class="mt-2 max-w-xl text-sm leading-relaxed text-ink-600">{{ $topic['text'] }}</p>
                                @if ($topic['links'])
                                    <ul class="mt-5 grid gap-x-6 gap-y-1 {{ ($topic['columns'] ?? 1) === 2 || count($topic['links']) > 7 ? 'sm:grid-cols-2' : '' }}">
                                        @foreach ($topic['links'] as $link)
                                            <li>
                                                <a href="{{ $link['url'] }}" class="group block rounded-md px-2 py-1.5 transition hover:bg-safari-50">
                                                    <span class="block text-[15px] leading-snug text-ink-800 group-hover:text-safari-700">
                                                        {{ $link['label'] }}
                                                        @if (! empty($link['new']))<x-new-badge class="ml-1 align-middle" />@endif
                                                        @if (! empty($link['badge']))<x-pdf-badge class="ml-1 align-middle">{{ $link['badge'] }}</x-pdf-badge>@endif
                                                    </span>
                                                    @if (! empty($link['meta']))
                                                        <span class="mt-0.5 block text-xs text-ink-500">{{ $link['meta'] }}</span>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                                @if (! empty($topic['all']))
                                    <a href="{{ $topic['all'][1] }}" class="mt-5 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-safari-700 hover:text-safari-800">{{ $topic['all'][0] }} <span aria-hidden="true">&rarr;</span></a>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- Talk to an expert --}}
                    <div class="col-span-3">
                        <div class="rounded-2xl bg-espresso-950 p-6 text-white">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Talk to a Safari Expert') }}</p>
                            @if ($primary)
                                <p class="mt-3 font-display text-lg leading-snug">{{ $primary['name'] ?: __('Our team') }}</p>
                                @if ($primary['role'])
                                    <p class="text-xs text-white/60">{{ __($primary['role']) }}</p>
                                @endif
                                <a href="{{ $primary['tel'] }}" class="mt-4 flex items-center gap-2 text-sm font-semibold hover:text-safari-300"><x-flag :code="$primary['flag']" /> {{ $primary['number'] }}</a>
                            @endif
                            <div class="mt-5 grid gap-2">
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-sm bg-[#25D366] px-4 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-white hover:bg-[#1ebe5a]">{{ __('WhatsApp') }}</a>
                                <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Plan Your Safari') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Mobile slide-in menu --}}
    <div x-show="mobileOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="{{ __('Menu') }}">
        <div x-show="mobileOpen" x-transition.opacity class="absolute inset-0 bg-espresso-950/60 backdrop-blur-sm" @click="mobileOpen = false"></div>

        <nav
            id="mobile-menu"
            x-show="mobileOpen"
            x-transition:enter="transition duration-300 ease-out"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition duration-200 ease-in"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="absolute inset-y-0 right-0 flex w-full max-w-sm flex-col bg-white shadow-2xl"
            aria-label="{{ __('Mobile') }}"
        >
            <div class="flex items-center justify-between border-b border-safari-100 px-5 py-4">
                <a href="{{ route('home') }}" class="flex items-center" aria-label="{{ __('Serengeti Kingdom Adventures home') }}">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ __('Serengeti Kingdom Adventures') }}" class="h-12 w-auto">
                    @else
                        <span class="font-display text-base font-semibold uppercase tracking-[0.18em] text-ink-900">{{ __('Serengeti Kingdom Adventures') }}</span>
                    @endif
                </a>
                <button type="button" @click="mobileOpen = false" class="flex h-11 w-11 items-center justify-center rounded-full bg-safari-50 text-ink-900" aria-label="{{ __('Close menu') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-5 py-4">
                <a href="{{ route('home') }}" class="flex items-center justify-between border-b border-safari-100 py-4 font-display text-lg font-semibold {{ request()->routeIs('home') ? 'text-safari-700' : 'text-ink-900' }}" @if (request()->routeIs('home')) aria-current="page" @endif>{{ __('Home') }}</a>

                @foreach ($menu as $item)
                    <div class="border-b border-safari-100">
                        <button type="button" @click="section = section === '{{ $item['key'] }}' ? null : '{{ $item['key'] }}'" class="flex w-full items-center justify-between py-4 font-display text-lg font-semibold {{ $item['active'] ? 'text-safari-700' : 'text-ink-900' }}" :aria-expanded="section === '{{ $item['key'] }}'">
                            {{ $item['label'] }}
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5 text-safari-600 transition" :class="section === '{{ $item['key'] }}' && 'rotate-180'"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                        </button>
                        <div x-show="section === '{{ $item['key'] }}'" x-collapse class="space-y-4 pb-5">
                            @foreach ($item['topics'] as $topic)
                                <div>
                                    <p class="px-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-600">{{ $topic['label'] }}@if (! empty($topic['badge'])) <x-pdf-badge class="ml-1.5 align-middle normal-case tracking-normal">{{ $topic['badge'] }}</x-pdf-badge>@endif</p>
                                    @if ($topic['links'])
                                        <div class="mt-1">
                                            @foreach ($topic['links'] as $link)
                                                <a href="{{ $link['url'] }}" class="block rounded-lg px-3 py-2 text-[15px] leading-snug text-ink-800 hover:bg-safari-50">{{ $link['label'] }}@if (! empty($link['new'])) <x-new-badge class="ml-1.5 align-middle" />@endif</a>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if (! empty($topic['all']))
                                        <a href="{{ $topic['all'][1] }}" class="mt-1 block rounded-lg px-3 py-2 text-sm font-semibold text-safari-700">{{ $topic['all'][0] }} &rarr;</a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <a href="{{ route('wishlist.show') }}" class="flex items-center justify-between border-b border-safari-100 py-4 font-display text-lg font-semibold {{ request()->routeIs('wishlist.*') ? 'text-safari-700' : 'text-ink-900' }}">
                    <span class="flex items-center gap-3">
                        <x-feature-icon name="heart" class="h-5 w-5 text-safari-600" />
                        {{ __('My Wishlist') }}
                    </span>
                    <span hidden data-wishlist-count class="flex h-6 min-w-6 items-center justify-center rounded-full bg-[#b8432f] px-1.5 font-sans text-xs font-semibold text-white"></span>
                </a>

                @if (\App\Support\SocialLinks::all())
                    <div class="mt-6">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-600">{{ __('Follow us') }}</p>
                        <x-social-links tone="light" class="mt-3" />
                    </div>
                @endif

                <div class="mt-6">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-600">{{ __('Language') }}</p>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        @foreach ($locales as $code => $locale)
                            <a href="{{ $localeUrl($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" class="rounded-sm border px-4 py-2.5 text-center text-sm font-medium {{ $code === $currentLocale ? 'border-safari-600 bg-safari-600 text-white' : 'border-safari-200 text-ink-800' }}">{{ $locale['name'] }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6 space-y-3 rounded-2xl bg-safari-50 p-5 text-sm">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-600">{{ __('Talk to a Safari Expert') }}</p>
                    @foreach ($numbers as $number)
                        <a href="{{ $number['tel'] }}" class="flex items-start gap-3 text-ink-900">
                            <x-flag :code="$number['flag']" class="mt-0.5" />
                            <span>
                                <span class="block font-semibold">{{ $number['number'] }}</span>
                                <span class="block text-xs text-ink-600">{{ $number['caption'] }}</span>
                            </span>
                        </a>
                    @endforeach
                    @if ($email)
                        <a href="mailto:{{ $email }}" class="flex items-center gap-3 font-semibold text-ink-900">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 text-safari-600"><path d="M3 4a2 2 0 00-2 2v1.161l8.441 4.221a1.25 1.25 0 001.118 0L19 7.162V6a2 2 0 00-2-2H3z" /><path d="M19 8.839l-7.77 3.885a2.75 2.75 0 01-2.46 0L1 8.839V14a2 2 0 002 2h14a2 2 0 002-2V8.839z" /></svg>
                            {{ $email }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-safari-100 p-5">
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-sm bg-[#25D366] px-4 py-3 text-xs font-semibold uppercase tracking-[0.12em] text-white">{{ __('WhatsApp') }}</a>
                <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Plan Safari') }}</a>
            </div>
        </nav>
    </div>

    <x-site-search />
</header>

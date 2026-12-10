@php
    use App\Filament\Pages\ManageHomepage;
    use App\Support\SiteImages;

    $c = fn (string $key) => ManageHomepage::text($key);
    $show = fn (string $key) => ManageHomepage::showsSection("home_show_{$key}");

    $heroImage = SiteImages::url('home_hero', 'hero', $heroTour?->getFirstMediaUrl('featured_image', 'hero'));
    $heroVideo = SiteImages::media('home_hero_video');
    $migrationMapImage = SiteImages::url('home_migration_map', 'hero');
    $expertPhoto = SiteImages::url('home_expert_photo', 'card');
    $introImage = SiteImages::url('home_intro', 'hero', $heroTour?->getFirstMediaUrl('featured_image', 'hero'));
    $introAlt = SiteImages::media('home_intro') ? SiteImages::alt('home_intro', $c('home_intro_heading')) : $heroTour?->name;

    // A second photograph that overlaps the intro image (chosen in the admin, otherwise a different tour from the hero).
    $collageImage = SiteImages::url('home_collage', 'card') ?? $featuredTours
        ->reject(fn ($tour) => $tour->is($heroTour))
        ->map(fn ($tour) => $tour->getFirstMediaUrl('featured_image', 'card'))
        ->filter()
        ->first();
    $homeVideos = SiteImages::all('home_videos');
    $homeRides = $show('cycling') ? \App\Models\BikeRide::published()->take(3)->load(['media', 'destinations']) : collect();

    // The three ways to travel, each pictured with one of its own tours.
    $journeyTypes = collect([
        ['type' => 'safari', 'label' => $c('home_way_safari_title'), 'desc' => $c('home_way_safari_text'), 'route' => 'tours.index'],
        ['type' => 'trekking', 'label' => $c('home_way_trekking_title'), 'desc' => $c('home_way_trekking_text'), 'route' => 'trekking.index'],
        ['type' => 'zanzibar', 'label' => $c('home_way_zanzibar_title'), 'desc' => $c('home_way_zanzibar_text'), 'route' => 'zanzibar.index'],
    ])->map(fn (array $item) => $item + [
        'image' => SiteImages::url('home_way_'.$item['type'], 'hero') ?? \App\Models\Tour::query()
            ->where('is_published', true)
            ->where('type', $item['type'])
            ->whereHas('media', fn ($query) => $query->where('collection_name', 'featured_image'))
            ->latest()
            ->first()
            ?->getFirstMediaUrl('featured_image', 'hero'),
    ]);
@endphp

<x-layout
    :title="$c('home_seo_title')"
    :description="$c('home_seo_description')"
    :keywords="$c('home_seo_keywords')"
>
    {{-- Hero --}}
    <section class="relative isolate flex min-h-[min(100svh,58rem)] items-end overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img
                src="{{ $heroImage }}"
                alt="{{ SiteImages::alt('home_hero', $c('home_hero_heading')) }}"
                class="absolute inset-0 h-full w-full object-cover"
            >
        @endif
        @if ($heroVideo)
            <video
                data-hero-video
                src="{{ $heroVideo->getUrl() }}"
                @if ($heroImage) poster="{{ $heroImage }}" @endif
                autoplay
                muted
                loop
                playsinline
                preload="metadata"
                aria-hidden="true"
                class="absolute inset-0 h-full w-full object-cover motion-reduce:hidden"
            ></video>
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950/90 via-espresso-950/25 to-espresso-950/40"></div>

        <div class="relative mx-auto w-full max-w-7xl px-6 pb-20 pt-40 sm:px-8 lg:px-12 lg:pb-28">
            <p class="label-caps text-safari-300">{{ $c('home_hero_subheading') }}</p>
            <h1 class="heading-hero mt-6 max-w-5xl text-white">
                {{ $c('home_hero_heading') }}
            </h1>
            <p class="mt-8 max-w-xl text-lg font-light leading-relaxed text-white/85">
                {{ $c('home_hero_subtext') }}
            </p>
            <div class="mt-10 flex flex-wrap gap-4">
                <a href="{{ route('plan-safari') }}" class="btn-solid">{{ $c('home_hero_button_primary') }}</a>
                <a href="{{ route('tours.index') }}" class="btn-outline-light">{{ $c('home_hero_button_secondary') }}</a>
            </div>
        </div>
    </section>

    {{-- Introduction: text beside an overlapping pair of photographs --}}
    <section class="section-pad overflow-hidden bg-safari-50">
        <div class="mx-auto grid max-w-7xl items-center gap-16 px-6 sm:px-8 lg:grid-cols-12 lg:gap-12 lg:px-12">
            <div class="lg:col-span-5">
                <p class="label-caps text-safari-600">{{ $c('home_intro_eyebrow') }}</p>
                <h2 class="heading-xl mt-6 text-ink-900">{{ $c('home_intro_heading') }}</h2>
                <div class="mt-8 space-y-5 text-[17px] font-light leading-relaxed text-ink-700">
                    <p>{{ $c('home_intro_paragraph_1') }}</p>
                    <p>{{ $c('home_intro_paragraph_2') }}</p>
                    <p>{{ $c('home_intro_paragraph_3') }}</p>
                </div>
                <a href="{{ route('pages.show', 'about-us') }}" class="btn-outline mt-10">{{ $c('home_intro_button') }}</a>
            </div>

            @if ($introImage)
                <div class="relative lg:col-span-6 lg:col-start-7">
                    <img src="{{ $introImage }}" alt="{{ $introAlt }}" loading="lazy" class="ml-auto aspect-[4/5] w-full object-cover {{ $collageImage ? 'sm:w-4/5' : '' }}">
                    @if ($collageImage)
                        <img src="{{ $collageImage }}" alt="" loading="lazy" class="absolute -bottom-10 left-0 hidden aspect-square w-1/2 border-[10px] border-safari-50 object-cover sm:block">
                    @endif
                </div>
            @endif
        </div>
    </section>

    {{-- Destinations: a mosaic of photographs --}}
    @if ($show('destinations') && $destinations->isNotEmpty())
        <section class="section-pad bg-white">
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="flex flex-wrap items-end justify-between gap-8">
                    <div class="max-w-2xl">
                        <p class="label-caps text-safari-600">{{ $c('home_destinations_eyebrow') }}</p>
                        <h2 class="heading-xl mt-6 text-ink-900">{{ $c('home_destinations_heading') }}</h2>
                    </div>
                    <a href="{{ route('destinations.index') }}" class="btn-outline">{{ $c('home_destinations_button') }}</a>
                </div>

                <div class="mt-14 grid auto-rows-[13rem] grid-cols-2 gap-3 sm:auto-rows-[16rem] sm:gap-5 lg:mt-20 lg:auto-rows-[19rem] lg:grid-cols-4">
                    @foreach ($destinations->take(8) as $destination)
                        @php
                            $featuredTile = $loop->first;
                            $wideTile = $loop->index === 5;
                            $media = $destination->getFirstMedia('gallery') ?: $destination->tours->first()?->getFirstMedia('featured_image');
                        @endphp
                        <a
                            data-seo-card
                            href="{{ route('destinations.show', $destination->slug) }}"
                            class="group relative overflow-hidden bg-espresso-900 {{ $featuredTile ? 'col-span-2 row-span-2' : '' }} {{ $wideTile ? 'col-span-2' : '' }}"
                        >
                            @if ($media)
                                <img src="{{ $media->getUrl($featuredTile || $wideTile ? 'hero' : 'card') }}" alt="{{ \App\Support\Seo::altText($media, $destination->name) }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/10 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 p-5 sm:p-7">
                                <h3 class="font-display font-normal italic leading-tight text-white {{ $featuredTile ? 'text-3xl sm:text-4xl' : 'text-xl sm:text-2xl' }}">{{ $destination->name }}</h3>
                                @if ($destination->tagline && $featuredTile)
                                    <p class="mt-3 hidden max-w-md text-sm font-light leading-relaxed text-white/80 sm:block">{{ $destination->tagline }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Ways to travel: safari, trek, beach --}}
    @if ($show('ways'))
    <section class="section-pad bg-espresso-950">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            <div class="mx-auto max-w-3xl text-center">
                <p class="label-caps text-safari-400">{{ $c('home_ways_eyebrow') }}</p>
                <h2 class="heading-xl mt-6 text-white">{{ $c('home_ways_heading') }}</h2>
                <p class="mx-auto mt-8 max-w-xl text-[17px] font-light leading-relaxed text-white/70">
                    {{ $c('home_ways_text') }}
                </p>
            </div>

            <div class="mt-14 grid gap-5 md:grid-cols-3 lg:mt-20">
                @foreach ($journeyTypes as $item)
                    <a href="{{ route($item['route']) }}" data-seo-card class="group relative block aspect-[4/5] overflow-hidden bg-espresso-800 md:aspect-[3/4]">
                        @if ($item['image'])
                            <img src="{{ $item['image'] }}" alt="{{ $item['label'] }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105">
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950/90 via-espresso-950/20 to-transparent"></div>
                        <div class="absolute inset-x-0 bottom-0 p-7 lg:p-9">
                            <h3 class="font-display text-3xl font-normal italic leading-tight text-white">{{ $item['label'] }}</h3>
                            <p class="mt-3 text-sm font-light leading-relaxed text-white/75">{{ $item['desc'] }}</p>
                            <span class="mt-6 flex h-11 w-11 items-center justify-center rounded-full border border-white/40 text-white transition group-hover:border-safari-400 group-hover:bg-safari-400">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L11.29 6.16a.75.75 0 111.02-1.1l4.5 4.25a.75.75 0 010 1.1l-4.5 4.25a.75.75 0 11-1.02-1.1l3.098-3.09H3.75A.75.75 0 013 10z" clip-rule="evenodd" /></svg>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-14 text-center">
                <a href="{{ route('plan-safari') }}" class="btn-outline-light">{{ $c('home_ways_button') }}</a>
            </div>
        </div>
    </section>
    @endif

    {{-- Signature journeys --}}
    @if ($show('journeys') && $featuredTours->isNotEmpty())
        <section class="section-pad bg-safari-50">
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="grid gap-10 lg:grid-cols-12 lg:items-end">
                    <div class="lg:col-span-7">
                        <p class="label-caps text-safari-600">{{ $c('home_journeys_eyebrow') }}</p>
                        <h2 class="heading-xl mt-6 text-ink-900">{{ $c('home_journeys_heading') }}</h2>
                        <p class="mt-8 max-w-2xl text-[17px] font-light leading-relaxed text-ink-700">
                            {{ $c('home_journeys_description') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3 lg:col-span-5 lg:justify-end">
                        <a href="{{ route('tours.index') }}" class="btn-solid">{{ $c('home_journeys_button_primary') }}</a>
                        <a href="{{ route('plan-safari') }}" class="btn-outline">{{ $c('home_journeys_button_secondary') }}</a>
                    </div>
                </div>

                <div class="mt-14 grid grid-cols-1 gap-x-8 gap-y-12 sm:grid-cols-2 lg:mt-20 lg:grid-cols-3">
                    @foreach ($featuredTours as $tour)
                        <x-tour-card :tour="$tour" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Bike rides: add-ons to any package --}}
    @if ($homeRides->isNotEmpty())
        <section class="section-pad bg-espresso-950" data-home-cycling>
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="grid gap-10 lg:grid-cols-12 lg:items-end">
                    <div class="lg:col-span-7">
                        <p class="label-caps text-safari-400">{{ $c('home_cycling_eyebrow') }}</p>
                        <h2 class="heading-xl mt-6 text-white">{{ $c('home_cycling_heading') }}</h2>
                        <p class="mt-8 max-w-2xl text-[17px] font-light leading-relaxed text-white/75">
                            {{ str_replace(':price', '$'.number_format(\App\Models\BikeRide::addOnPrice()), $c('home_cycling_text')) }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3 lg:col-span-5 lg:justify-end">
                        <a href="{{ route('cycling.index') }}" class="btn-solid">{{ $c('home_cycling_button') }}</a>
                        <a href="{{ route('plan-safari') }}?bike=1" class="btn-outline-light">{{ __('Add to My Trip') }}</a>
                    </div>
                </div>

                <div class="mt-14 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:mt-20 lg:grid-cols-3">
                    @foreach ($homeRides as $ride)
                        <x-ride-card :ride="$ride" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Why book with us --}}
    @if ($show('why'))
    <section class="section-pad bg-white">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            <div class="grid gap-10 lg:grid-cols-12">
                <h2 class="heading-xl text-ink-900 lg:col-span-6">{{ $c('home_why_heading') }}</h2>
                <p class="text-[17px] font-light leading-relaxed text-ink-700 lg:col-span-5 lg:col-start-8 lg:pt-3">
                    {{ $c('home_why_text') }}
                </p>
            </div>

            <div class="mt-16 grid gap-x-12 gap-y-12 sm:grid-cols-3 lg:mt-24">
                @foreach ([
                    ['icon' => 'sparkles', 'title' => $c('home_feature_1_title'), 'text' => $c('home_feature_1_text')],
                    ['icon' => 'user-group', 'title' => $c('home_feature_2_title'), 'text' => $c('home_feature_2_text')],
                    ['icon' => 'heart', 'title' => $c('home_feature_3_title'), 'text' => $c('home_feature_3_text')],
                ] as $feature)
                    <div class="border-t border-ink-900/15 pt-8">
                        <x-feature-icon :name="$feature['icon']" class="h-7 w-7 text-safari-500" />
                        <p class="label-caps mt-6 text-ink-900">{{ $feature['title'] }}</p>
                        <p class="mt-4 font-light leading-relaxed text-ink-700">{{ $feature['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    @if ($show('midcta'))
        <x-cta-banner :title="$c('home_midcta_title')">
            {{ $c('home_midcta_text') }}
        </x-cta-banner>
    @endif

    {{-- Great Migration calendar --}}
    @if ($show('migration'))
    <section class="section-pad bg-safari-50">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            <div class="grid items-center gap-14 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-6">
                    <p class="label-caps text-safari-600">{{ $c('home_migration_eyebrow') }}</p>
                    <h2 class="heading-xl mt-6 text-ink-900">{{ $c('home_migration_heading') }}</h2>
                    @if ($migrationMapImage)
                        <img src="{{ $migrationMapImage }}" alt="{{ $c('home_migration_heading') }}" loading="lazy" class="mt-10 w-full">
                    @endif
                </div>
                <div class="lg:col-span-5 lg:col-start-8">
                    <h3 class="font-display text-2xl font-normal italic text-ink-900 sm:text-3xl">{{ $c('home_migration_subheading') }}</h3>
                    <p class="mt-6 font-light leading-relaxed text-ink-700">
                        {{ $c('home_migration_text') }}
                    </p>
                    <dl class="mt-10">
                        @foreach ([1, 2, 3, 4] as $number)
                            @php
                                $season = ['period' => html_entity_decode($c("home_migration_{$number}_period"), ENT_QUOTES | ENT_HTML5), 'text' => $c("home_migration_{$number}_text")];
                            @endphp
                            @continue(blank($season['period']) && blank($season['text']))
                            <div class="flex gap-6 border-t border-ink-900/15 py-5">
                                <dt class="w-28 flex-shrink-0 font-display text-lg italic text-safari-600">{{ $season['period'] }}</dt>
                                <dd class="text-sm font-light leading-relaxed text-ink-700">{{ $season['text'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <a href="{{ route('pages.show', 'great-migration-safari-in-tanzania') }}" class="btn-solid mt-8">{{ $c('home_migration_button') }}</a>
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- How it works --}}
    @if ($show('steps'))
    <section class="section-pad bg-white">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            <div class="grid gap-16 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-7">
                    <h2 class="heading-xl text-ink-900">{{ $c('home_steps_heading') }}</h2>
                    <div class="mt-12">
                        @foreach ([1, 2, 3] as $number)
                            @php
                                $step = ['title' => $c("home_step_{$number}_title"), 'text' => $c("home_step_{$number}_text")];
                            @endphp
                            <div class="flex gap-8 border-t border-ink-900/15 py-8">
                                <span class="w-14 flex-shrink-0 font-display text-4xl font-light italic text-safari-400" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <div>
                                    <p class="font-display text-2xl font-normal italic text-ink-900">{{ $step['title'] }}</p>
                                    <p class="mt-3 font-light leading-relaxed text-ink-700">{{ $step['text'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col justify-center bg-safari-50 p-10 sm:p-14 lg:col-span-4 lg:col-start-9">
                    @if ($expertPhoto)
                        <img src="{{ $expertPhoto }}" alt="{{ __('Serengeti Kingdom Adventures safari expert') }}" class="h-24 w-24 rounded-full object-cover">
                    @endif
                    <h3 class="mt-8 font-display text-3xl font-normal italic leading-tight text-ink-900">{{ $c('home_expert_heading') }}</h3>
                    <p class="mt-5 font-light leading-relaxed text-ink-700">
                        {{ $c('home_expert_text') }}
                    </p>
                    <a href="{{ route('plan-safari') }}" class="btn-solid mt-8 self-start">{{ $c('home_expert_button') }}</a>
                </div>
            </div>
        </div>
    </section>
    @endif

    @if ($show('team') && $teamMembers->isNotEmpty())
        <section
            class="section-pad bg-espresso-950"
            x-data="{
                index: 0,
                perPage: 3,
                total: {{ $teamMembers->count() }},
                modalOpen: false,
                activeIndex: 0,
                members: {{ \Illuminate\Support\Js::from($teamMembers->map(fn ($member) => [
                    'name' => $member->name,
                    'role' => $member->role,
                    'bio' => $member->bio,
                    'phone' => ($contact = \App\Support\ContactNumbers::forTeamMember($member))['number'] ?? null,
                    'tel' => $contact['tel'] ?? null,
                    'flag' => $contact['flag'] ?? null,
                    'whatsapp' => $contact['whatsapp'] ?? null,
                    'email' => $member->email,
                    'photo' => $member->getFirstMediaUrl('photo', 'hero'),
                ])) }},
                get maxIndex() { return Math.max(0, this.total - this.perPage) },
                setPerPage() {
                    this.perPage = window.innerWidth >= 1024 ? 3 : (window.innerWidth >= 640 ? 2 : 1);
                    this.index = Math.min(this.index, this.maxIndex);
                },
                next() { this.index = this.index >= this.maxIndex ? 0 : this.index + 1 },
                prev() { this.index = this.index <= 0 ? this.maxIndex : this.index - 1 },
                openModal(i) { this.activeIndex = i; this.modalOpen = true },
            }"
            x-init="setPerPage(); window.addEventListener('resize', () => setPerPage())"
        >
            <div class="mx-auto max-w-6xl px-4 text-center sm:px-6 lg:px-8">
                <p class="label-caps text-safari-400">{{ $c('home_team_eyebrow') }}</p>
                <h2 class="heading-xl mt-6 text-white">{{ $c('home_team_heading') }}</h2>
                <p class="mx-auto mt-8 max-w-2xl text-[17px] font-light leading-relaxed text-white/70">
                    {{ $c('home_team_text') }}
                </p>

                <div class="relative mt-14">
                    <div class="overflow-hidden">
                        <div class="flex transition-transform duration-500 ease-out" :style="`transform: translateX(-${index * (100 / perPage)}%)`">
                            @foreach ($teamMembers as $member)
                                @php $photo = $member->getFirstMediaUrl('photo', 'card'); @endphp
                                <div class="shrink-0 px-3" :style="`width: ${100 / perPage}%`">
                                    <button
                                        type="button"
                                        @click="openModal({{ $loop->index }})"
                                        class="group w-full bg-white/5 p-10 text-center ring-1 ring-white/10 transition hover:bg-white/10"
                                    >
                                        @if ($photo)
                                            <img src="{{ $photo }}" alt="{{ $member->name }}" class="mx-auto h-32 w-32 rounded-full object-cover ring-4 ring-white/10 transition group-hover:ring-safari-400">
                                        @endif
                                        <p class="mt-6 font-display text-2xl font-normal italic text-white">{{ $member->name }}</p>
                                        @if ($member->role)
                                            <p class="label-caps mt-2 text-safari-300">{{ $member->role }}</p>
                                        @endif
                                        @if ($member->bio)
                                            <p class="mx-auto mt-4 line-clamp-3 max-w-sm text-sm font-light leading-relaxed text-white/70">{{ $member->bio }}</p>
                                        @endif
                                        <span class="label-caps mt-6 inline-block text-safari-300 group-hover:text-safari-200">{{ __('View Profile →') }}</span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-8 flex items-center justify-center gap-4" x-show="maxIndex > 0" x-cloak>
                        <button type="button" @click="prev()" aria-label="{{ __('Previous team member') }}" class="flex h-10 w-10 items-center justify-center rounded-full border border-white/20 text-white transition hover:bg-white/10">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 010 1.06L8.06 10l4.73 4.71a.75.75 0 11-1.06 1.06l-5.25-5.25a.75.75 0 010-1.06l5.25-5.25a.75.75 0 011.06 0z" clip-rule="evenodd" /></svg>
                        </button>
                        <button type="button" @click="next()" aria-label="{{ __('Next team member') }}" class="flex h-10 w-10 items-center justify-center rounded-full border border-white/20 text-white transition hover:bg-white/10">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 010-1.06L11.94 10 7.21 5.29a.75.75 0 111.06-1.06l5.25 5.25a.75.75 0 010 1.06l-5.25 5.25a.75.75 0 01-1.06 0z" clip-rule="evenodd" /></svg>
                        </button>
                    </div>
                </div>

                <a href="{{ route('pages.show', 'about-us') }}" class="btn-outline-light mt-14 inline-flex">
                    {{ $c('home_team_button') }}
                </a>
            </div>

            <div
                x-show="modalOpen"
                x-cloak
                @keydown.escape.window="modalOpen = false"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <div @click="modalOpen = false" x-show="modalOpen" x-transition.opacity class="absolute inset-0 bg-black/75"></div>

                <div x-show="modalOpen" x-transition class="relative grid w-full max-w-3xl grid-cols-1 overflow-hidden rounded-2xl bg-white shadow-2xl sm:grid-cols-2">
                    <button
                        type="button"
                        @click="modalOpen = false"
                        aria-label="{{ __('Close') }}"
                        class="absolute right-4 top-4 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-ink-900 shadow-sm transition hover:bg-white"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>

                    <div class="aspect-[4/3] sm:aspect-auto">
                        <img :src="members[activeIndex]?.photo" :alt="members[activeIndex]?.name" class="h-full w-full object-cover">
                    </div>

                    <div class="flex flex-col justify-center p-8">
                        <p class="font-display text-2xl font-semibold text-ink-900" x-text="members[activeIndex]?.name"></p>
                        <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-safari-600" x-text="members[activeIndex]?.role"></p>
                        <p class="mt-4 text-sm leading-relaxed text-ink-700" x-text="members[activeIndex]?.bio"></p>
                        <div class="mt-6 space-y-3 border-t border-safari-100 pt-5" x-show="members[activeIndex]?.phone || members[activeIndex]?.email">
                            <a :href="members[activeIndex]?.tel" x-show="members[activeIndex]?.phone" class="flex items-center gap-3 font-semibold text-ink-900 hover:text-safari-700">
                                <span x-show="members[activeIndex]?.flag === 'us'" class="flex"><x-flag code="us" /></span>
                                <span x-show="members[activeIndex]?.flag === 'tz'" class="flex"><x-flag code="tz" /></span>
                                <svg x-show="! members[activeIndex]?.flag" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 text-safari-600"><path fill-rule="evenodd" d="M2 3.5A1.5 1.5 0 013.5 2h1.148a1.5 1.5 0 011.465 1.175l.513 2.31a1.5 1.5 0 01-1.024 1.743l-1.33.443a11.026 11.026 0 006.064 6.064l.443-1.33a1.5 1.5 0 011.743-1.024l2.31.513A1.5 1.5 0 0118 13.352V14.5a1.5 1.5 0 01-1.5 1.5H15C8.096 16 2.5 10.404 2.5 3.5V3.5z" clip-rule="evenodd" /></svg>
                                <span x-text="members[activeIndex]?.phone"></span>
                            </a>
                            <a :href="`mailto:${members[activeIndex]?.email}`" x-show="members[activeIndex]?.email" class="flex items-center gap-3 text-sm text-safari-600 hover:text-safari-700">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path d="M3 4a2 2 0 00-2 2v1.161l8.441 4.221a1.25 1.25 0 001.118 0L19 7.162V6a2 2 0 00-2-2H3z" /><path d="M19 8.839l-7.77 3.885a2.75 2.75 0 01-2.46 0L1 8.839V14a2 2 0 002 2h14a2 2 0 002-2V8.839z" /></svg>
                                <span x-text="members[activeIndex]?.email" class="break-all"></span>
                            </a>
                            <a :href="members[activeIndex]?.whatsapp" x-show="members[activeIndex]?.whatsapp" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-sm bg-[#25D366] px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-white hover:bg-[#1ebe5a]">
                                {{ __('Call or WhatsApp') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($show('impact') && $charityPage)
        <x-spotlight
            :image="SiteImages::url('home_impact', 'hero', $destinations->first()?->tours->first()?->getFirstMediaUrl('featured_image', 'hero'))"
            :eyebrow="$c('home_impact_eyebrow')"
            :title="$c('home_impact_title')"
            :button-text="$c('home_impact_button')"
            :button-url="route('pages.show', 'charity')"
        >
            {{ $c('home_impact_text') }}
        </x-spotlight>
    @endif

    @if ($show('videos') && $homeVideos->isNotEmpty())
        <section class="section-pad bg-espresso-950" data-home-videos>
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="label-caps text-safari-400">{{ $c('home_videos_eyebrow') }}</p>
                    <h2 class="heading-xl mt-6 text-white">{{ $c('home_videos_heading') }}</h2>
                    <p class="mt-8 text-[17px] font-light leading-relaxed text-white/70">
                        {{ $c('home_videos_text') }}
                    </p>
                </div>

                <div class="mt-14 grid gap-5 sm:grid-cols-2 lg:mt-20 lg:grid-cols-3">
                    @foreach ($homeVideos->take(6) as $video)
                        <x-video-card :video="$video" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($show('blog') && $latestPosts->isNotEmpty())
        <section class="section-pad bg-white">
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="label-caps text-safari-600">{{ $c('home_blog_eyebrow') }}</p>
                    <h2 class="heading-xl mt-6 text-ink-900">{{ $c('home_blog_heading') }}</h2>
                    <p class="mt-8 text-[17px] font-light leading-relaxed text-ink-700">
                        {{ $c('home_blog_text') }}
                    </p>
                </div>
                <div
                    x-data="{
                        atStart: true,
                        atEnd: false,
                        update() {
                            const track = this.$refs.track;
                            this.atStart = track.scrollLeft <= 4;
                            this.atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
                        },
                        slide(direction) {
                            this.$refs.track.scrollBy({ left: direction * this.$refs.track.clientWidth, behavior: 'smooth' });
                        },
                    }"
                    x-init="update()"
                    @resize.window.debounce.150ms="update()"
                    class="mt-10"
                >
                    <div x-show="!(atStart && atEnd)" class="mb-6 flex justify-end gap-3">
                        <button
                            type="button"
                            @click="slide(-1)"
                            :disabled="atStart"
                            aria-label="{{ __('Previous articles') }}"
                            class="flex h-11 w-11 items-center justify-center rounded-full border border-safari-300 text-safari-700 transition hover:bg-safari-600 hover:text-white disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent disabled:hover:text-safari-700"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5 rotate-180"><path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L11.29 6.16a.75.75 0 111.02-1.1l4.5 4.25a.75.75 0 010 1.1l-4.5 4.25a.75.75 0 11-1.02-1.1l3.098-3.09H3.75A.75.75 0 013 10z" clip-rule="evenodd" /></svg>
                        </button>
                        <button
                            type="button"
                            @click="slide(1)"
                            :disabled="atEnd"
                            aria-label="{{ __('Next articles') }}"
                            class="flex h-11 w-11 items-center justify-center rounded-full border border-safari-300 text-safari-700 transition hover:bg-safari-600 hover:text-white disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent disabled:hover:text-safari-700"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5"><path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L11.29 6.16a.75.75 0 111.02-1.1l4.5 4.25a.75.75 0 010 1.1l-4.5 4.25a.75.75 0 11-1.02-1.1l3.098-3.09H3.75A.75.75 0 013 10z" clip-rule="evenodd" /></svg>
                        </button>
                    </div>

                    <div
                        x-ref="track"
                        @scroll.debounce.50ms="update()"
                        class="-my-4 flex snap-x snap-mandatory gap-6 overflow-x-auto py-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                    >
                        @foreach ($latestPosts as $post)
                            <x-blog-card :post="$post" class="w-full flex-shrink-0 snap-start sm:w-[calc(50%-0.75rem)] lg:w-[calc((100%-3rem)/3)]" />
                        @endforeach
                    </div>
                </div>

                <div class="mt-12 text-center">
                    <a href="{{ route('blog.index') }}" class="btn-outline">{{ $c('home_blog_button') }}</a>
                </div>
            </div>
        </section>
    @endif
</x-layout>

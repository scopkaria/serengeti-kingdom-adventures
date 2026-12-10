@php
    use App\Filament\Pages\ManageCyclingPage;
    use App\Support\MediaPreview;
    use App\Support\SiteImages;

    $c = fn (string $key) => ManageCyclingPage::text($key);

    $heroImage = SiteImages::url('cycling_hero', 'hero', $rides->first()?->getFirstMediaUrl('featured_image', 'hero'));
    $heroVideo = SiteImages::media('cycling_hero_video');
    $videos = SiteImages::all('cycling_videos');
    $gallery = SiteImages::all('cycling_gallery');
    // The first photo fills four cells of the four-column grid; drop any that would leave a gap in the last row.
    $gallery = $gallery->count() >= 5 ? $gallery->take($gallery->count() - (($gallery->count() + 3) % 4)) : $gallery;
    $mapRoutes = $rides->filter->hasRide()->map->rideMapRoute()->values()->all();
    $addUrl = route('plan-safari').'?bike=1';
    $price = '$'.number_format(\App\Models\BikeRide::addOnPrice());

    $title = \App\Support\Seo\StaticPages::title('cycling');
    $description = \App\Support\Seo\StaticPages::description('cycling');
@endphp

<x-layout
    :title="$title"
    :description="$description"
    :canonical="route('cycling.index')"
    :image="$heroImage"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => __('Home'), 'url' => route('home')],
        ['name' => __('Cycling'), 'url' => route('cycling.index')],
    ])])"
>
    {{-- Hero --}}
    <section class="relative isolate flex min-h-[min(88svh,52rem)] items-end overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="{{ SiteImages::alt('cycling_hero', $c('cycling_hero_heading')) }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        @if ($heroVideo)
            <video data-hero-video src="{{ $heroVideo->getUrl() }}" @if ($heroImage) poster="{{ $heroImage }}" @endif autoplay muted loop playsinline preload="metadata" aria-hidden="true" class="absolute inset-0 h-full w-full object-cover motion-reduce:hidden"></video>
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950/90 via-espresso-950/30 to-espresso-950/40"></div>

        <div class="relative mx-auto w-full max-w-7xl px-6 pb-20 pt-40 sm:px-8 lg:px-12">
            <p class="label-caps text-safari-300">{{ $c('cycling_hero_eyebrow') }}</p>
            <h1 class="heading-hero mt-6 max-w-4xl text-white">{{ $c('cycling_hero_heading') }}</h1>
            <p class="mt-8 max-w-xl text-lg font-light leading-relaxed text-white/85">{{ $c('cycling_hero_text') }}</p>
            <div class="mt-10 flex flex-wrap gap-4">
                <a href="{{ $addUrl }}" class="btn-solid">{{ $c('cycling_button') }}</a>
                <a href="#rides" class="btn-outline-light">{{ $c('cycling_routes_heading') }}</a>
            </div>
        </div>
    </section>

    {{-- Introduction and how the add-on works --}}
    <section class="section-pad bg-safari-50">
        <div class="mx-auto grid max-w-7xl gap-14 px-6 sm:px-8 lg:grid-cols-12 lg:px-12">
            <div class="lg:col-span-6">
                <h2 class="heading-xl text-ink-900">{{ $c('cycling_intro_heading') }}</h2>
                <p class="mt-8 text-[17px] font-light leading-relaxed text-ink-700">{{ $c('cycling_intro_text') }}</p>
            </div>
            <div class="lg:col-span-6">
                <div class="bg-white p-8 ring-1 ring-safari-100 sm:p-10" data-bike-addon>
                    <p class="label-caps text-safari-600">{{ $c('cycling_addon_heading') }}</p>
                    <p class="mt-5 font-display text-5xl text-ink-900">{{ $price }} <span class="text-lg text-ink-600">{{ __('per person') }}</span></p>
                    <p class="mt-5 text-[15px] leading-relaxed text-ink-700">{{ $c('cycling_addon_text') }}</p>
                    <ol class="mt-8 space-y-5">
                        @foreach ([1, 2, 3] as $step)
                            <li class="flex gap-4">
                                <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-safari-600 text-sm font-semibold text-white">{{ $step }}</span>
                                <span>
                                    <span class="block font-display text-lg text-ink-900">{{ $c("cycling_step_{$step}_title") }}</span>
                                    <span class="mt-1 block text-sm text-ink-600">{{ $c("cycling_step_{$step}_text") }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                    <a href="{{ $addUrl }}" class="btn-solid mt-8 inline-flex">{{ $c('cycling_button') }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- The rides --}}
    @if ($rides->isNotEmpty())
        <section id="rides" class="section-pad scroll-mt-24 bg-white">
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="mx-auto max-w-3xl text-center">
                    <h2 class="heading-xl text-ink-900">{{ $c('cycling_routes_heading') }}</h2>
                    <p class="mt-6 text-[17px] font-light leading-relaxed text-ink-700">{{ $c('cycling_routes_text') }}</p>
                </div>
                <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($rides as $ride)
                        <x-ride-card :ride="$ride" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Every ride on one map --}}
    @if ($mapRoutes)
        <section class="section-pad bg-safari-50">
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <h2 class="heading-xl text-ink-900">{{ $c('cycling_map_heading') }}</h2>
                <p class="mt-6 max-w-2xl text-[17px] font-light leading-relaxed text-ink-700">{{ $c('cycling_map_text') }}</p>
                <x-mountain-map class="mt-10" mode="overview" :routes="$mapRoutes" :label="$c('cycling_map_heading')" :labels="['view' => __('See the route'), 'routes' => __('Bike rides'), 'summit' => __('Highest point')]" />
            </div>
        </section>
    @endif

    {{-- Videos --}}
    @if ($videos->isNotEmpty())
        <section class="section-pad bg-espresso-950" data-cycling-videos>
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="heading-xl text-white">{{ $c('cycling_videos_heading') }}</h2>
                    <p class="mt-6 text-[17px] font-light leading-relaxed text-white/70">{{ $c('cycling_videos_text') }}</p>
                </div>
                <div class="mt-14 grid gap-8 {{ $videos->count() > 1 ? 'md:grid-cols-2' : 'mx-auto max-w-4xl' }}">
                    @foreach ($videos as $video)
                        @php
                            $poster = MediaPreview::poster($video, 'hero');
                        @endphp
                        <figure>
                            <video src="{{ $video->getUrl() }}" @if ($poster) poster="{{ $poster }}" @endif controls playsinline preload="none" class="aspect-video w-full bg-black object-cover"></video>
                            <figcaption class="mt-3 font-display text-lg italic text-white">{{ $video->name }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Photos --}}
    @if ($gallery->isNotEmpty())
        <section class="section-pad bg-white">
            <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
                <h2 class="heading-xl text-center text-ink-900">{{ $c('cycling_gallery_heading') }}</h2>
                <div class="mt-12 grid grid-cols-2 gap-3 md:grid-cols-4">
                    @foreach ($gallery as $photo)
                        <img src="{{ MediaPreview::url($photo, 'card') }}" alt="{{ MediaPreview::alt($photo, $c('cycling_gallery_heading')) }}" loading="lazy" class="aspect-[4/3] w-full object-cover {{ $loop->first ? 'md:col-span-2 md:row-span-2 md:aspect-auto md:h-full' : '' }}">
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-cta-banner :title="$c('cycling_button')" :button-url="$addUrl">
        {{ $c('cycling_step_3_text') }}
    </x-cta-banner>
</x-layout>

@php
    use App\Filament\Pages\ManageExperiencePages;
    use App\Support\SiteImages;

    $c = fn (string $key) => ManageExperiencePages::copy($key);
    $heroImage = SiteImages::url('add_ons_hero', 'hero', $addOns->first()?->getFirstMediaUrl('featured_image', 'hero'));
    $bikePrice = \App\Models\BikeRide::addOnPrice();
    $rideMedia = $rides->first()?->getFirstMedia('featured_image');
@endphp

<x-layout
    :title="\App\Support\Seo\StaticPages::title('add_ons')"
    :description="\App\Support\Seo\StaticPages::description('add_ons')"
    :canonical="route('add-ons.index')"
    :image="$heroImage"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => __('Home'), 'url' => route('home')],
        ['name' => __('Add-ons'), 'url' => route('add-ons.index')],
    ])])"
>
    <section class="relative isolate flex min-h-[62vh] items-end overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="{{ SiteImages::alt('add_ons_hero', $c('add_ons_hero_heading')) }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950/95 via-espresso-950/40 to-espresso-950/30"></div>
        <div class="relative mx-auto w-full max-w-7xl px-6 pb-20 pt-40 sm:px-8 lg:px-12">
            <p class="label-caps text-safari-300">{{ $c('add_ons_hero_eyebrow') }}</p>
            <h1 class="heading-hero mt-6 max-w-4xl text-white">{{ $c('add_ons_hero_heading') }}</h1>
            <p class="mt-8 max-w-2xl text-lg font-light leading-relaxed text-white/85">{{ $c('add_ons_hero_text') }}</p>
        </div>
    </section>

    <section class="section-pad bg-safari-50">
        <div class="mx-auto grid max-w-7xl gap-8 px-6 sm:px-8 md:grid-cols-2 lg:grid-cols-3 lg:px-12">
            @foreach ($addOns as $addOn)
                @php
                    $media = $addOn->getFirstMedia('featured_image');
                @endphp
                <a href="{{ route('add-ons.show', $addOn->slug) }}" data-seo-card class="group relative flex flex-col overflow-hidden bg-white ring-1 ring-safari-100 transition duration-300 hover:shadow-xl">
                    @if ($addOn->is_new)
                        <x-new-badge class="absolute left-4 top-4 z-10 px-3 py-1 shadow-md" />
                    @endif
                    <div class="aspect-[4/3] overflow-hidden bg-gradient-to-br from-safari-700 to-espresso-950">
                        @if ($media)
                            <img src="{{ $media->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($media, $addOn->name) }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col p-7">
                        <p class="eyebrow">{{ $addOn->priceLabel() ? __(':price per person', ['price' => $addOn->priceLabel()]) : __('Price on request') }}</p>
                        <h2 class="mt-4 font-display text-3xl font-normal italic text-ink-900 transition group-hover:text-safari-600">{{ $addOn->name }}</h2>
                        @if ($addOn->tagline)
                            <p class="mt-3 text-[15px] leading-relaxed text-ink-700">{{ $addOn->tagline }}</p>
                        @endif
                        <span class="mt-auto pt-6 text-xs font-semibold uppercase tracking-[0.14em] text-safari-700">{{ __('Read more') }} &rarr;</span>
                    </div>
                </a>
            @endforeach

            @if ($rides->isNotEmpty())
                <a href="{{ route('cycling.index') }}" data-seo-card class="group relative flex flex-col overflow-hidden bg-white ring-1 ring-safari-100 transition duration-300 hover:shadow-xl">
                    <x-new-badge class="absolute left-4 top-4 z-10 px-3 py-1 shadow-md" />
                    <div class="aspect-[4/3] overflow-hidden bg-safari-100">
                        @if ($rideMedia)
                            <img src="{{ $rideMedia->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($rideMedia, __('Guided Bike Rides')) }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col p-7">
                        <p class="eyebrow">{{ __(':price per person', ['price' => '$'.number_format($bikePrice)]) }}</p>
                        <h2 class="mt-4 font-display text-3xl font-normal italic text-ink-900 transition group-hover:text-safari-600">{{ __('Guided Bike Rides') }}</h2>
                        <p class="mt-3 text-[15px] leading-relaxed text-ink-700">{{ trans_choice(':count mapped ride, from Lake Duluti to the Shira Plateau on Kilimanjaro.|:count mapped rides, from Lake Duluti to the Shira Plateau on Kilimanjaro.', $rides->count(), ['count' => $rides->count()]) }}</p>
                        <span class="mt-auto pt-6 text-xs font-semibold uppercase tracking-[0.14em] text-safari-700">{{ __('See the bike rides') }} &rarr;</span>
                    </div>
                </a>
            @endif
        </div>
    </section>

    <section class="section-pad bg-white">
        <div class="mx-auto max-w-3xl px-6 sm:px-8">
            <h2 class="heading-xl text-ink-900">{{ $c('add_ons_body_heading') }}</h2>
            <div class="prose-content mt-8 text-[17px]">{!! $c('add_ons_body') !!}</div>
        </div>
    </section>

    <x-cta-banner :title="__('Add to My Trip')" :button-url="route('plan-safari')">
        {{ __('Tick the add-ons you would like on the trip request form and see your estimate straight away.') }}
    </x-cta-banner>
</x-layout>

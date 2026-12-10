@php
    use App\Filament\Pages\ManageExperiencePages;
    use App\Support\SiteImages;

    $c = fn (string $key) => ManageExperiencePages::copy($key);
    $heroImage = SiteImages::url('culture_hero', 'hero', $cultures->first()?->getFirstMediaUrl('featured_image', 'hero'));
@endphp

<x-layout
    :title="\App\Support\Seo\StaticPages::title('culture')"
    :description="\App\Support\Seo\StaticPages::description('culture')"
    :canonical="route('culture.index')"
    :image="$heroImage"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => __('Home'), 'url' => route('home')],
        ['name' => __('Cultures of Tanzania'), 'url' => route('culture.index')],
    ])])"
>
    <section class="relative isolate flex min-h-[70vh] items-end overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="{{ SiteImages::alt('culture_hero', $c('culture_hero_heading')) }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950/95 via-espresso-950/40 to-espresso-950/30"></div>
        <div class="relative mx-auto w-full max-w-7xl px-6 pb-20 pt-40 sm:px-8 lg:px-12">
            <p class="label-caps text-safari-300">{{ $c('culture_hero_eyebrow') }}</p>
            <h1 class="heading-hero mt-6 max-w-4xl text-white">{{ $c('culture_hero_heading') }}</h1>
            <p class="mt-8 max-w-2xl text-lg font-light leading-relaxed text-white/85">{{ $c('culture_hero_text') }}</p>
        </div>
    </section>

    @if ($cultures->isNotEmpty())
        <section class="section-pad bg-safari-50">
            <div class="mx-auto grid max-w-7xl gap-8 px-6 sm:px-8 md:grid-cols-2 lg:grid-cols-3 lg:px-12">
                @foreach ($cultures as $culture)
                    @php
                        $media = $culture->getFirstMedia('featured_image');
                    @endphp
                    <a href="{{ route('culture.show', $culture->slug) }}" data-seo-card class="group flex flex-col overflow-hidden bg-white ring-1 ring-safari-100 transition duration-300 hover:shadow-xl">
                        <div class="aspect-[4/3] overflow-hidden bg-gradient-to-br from-safari-700 to-espresso-950">
                            @if ($media)
                                <img src="{{ $media->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($media, $culture->name) }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @else
                                <div class="flex h-full items-end p-7"><span class="font-display text-4xl italic text-white/90">{{ $culture->name }}</span></div>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-7">
                            @if ($culture->destinations->isNotEmpty())
                                <p class="eyebrow">{{ $culture->destinations->pluck('name')->implode(' · ') }}</p>
                            @endif
                            <h2 class="mt-4 font-display text-3xl font-normal italic text-ink-900 transition group-hover:text-safari-600">{{ $culture->name }}</h2>
                            @if ($culture->tagline)
                                <p class="mt-3 text-[15px] leading-relaxed text-ink-700">{{ $culture->tagline }}</p>
                            @endif
                            <span class="mt-auto pt-6 text-xs font-semibold uppercase tracking-[0.14em] text-safari-700">{{ __('Read more') }} &rarr;</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="section-pad bg-white">
        <div class="mx-auto max-w-3xl px-6 sm:px-8">
            <h2 class="heading-xl text-ink-900">{{ $c('culture_body_heading') }}</h2>
            <div class="prose-content mt-8 text-[17px]">{!! $c('culture_body') !!}</div>
        </div>
    </section>

    <x-cta-banner :title="__('Add a Cultural Visit to Your Safari')" :button-url="route('plan-safari').'?experience='.urlencode(__('Cultural Experiences'))">
        {{ __('Tell us which people you would like to meet, and we will plan the visit into your itinerary.') }}
    </x-cta-banner>
</x-layout>

@php
    $heroMedia = $addOn->getFirstMedia('featured_image') ?: $addOn->getFirstMedia('gallery');
    $gallery = $addOn->getMedia('gallery');
    $keyFacts = array_values(array_filter((array) $addOn->key_facts, fn ($fact) => is_array($fact) && filled($fact['label'] ?? null) && filled($fact['value'] ?? null)));
    $inclusions = array_values(array_filter((array) $addOn->inclusions));
    $faqs = array_values(array_filter((array) $addOn->faqs, fn ($faq) => is_array($faq) && filled($faq['question'] ?? null) && filled($faq['answer'] ?? null)));
    $price = $addOn->priceLabel();
@endphp

<x-layout
    :title="$addOn->seoTitle()"
    :description="$addOn->seoDescription()"
    :canonical="$addOn->seoCanonicalUrl()"
    :noindex="$addOn->noindex"
    :image="$addOn->seoImageUrl()"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => __('Home'), 'url' => route('home')],
        ['name' => __('Add-ons'), 'url' => route('add-ons.index')],
        ['name' => $addOn->name, 'url' => $addOn->seoCanonicalUrl()],
    ])])"
>
    <section class="relative isolate flex min-h-[66vh] items-end overflow-hidden bg-gradient-to-br from-safari-800 to-espresso-950">
        @if ($heroMedia)
            <img src="{{ $heroMedia->getUrl('hero') }}" alt="{{ \App\Support\Seo::altText($heroMedia, $addOn->name) }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/30 to-espresso-950/10"></div>
        <div class="relative mx-auto w-full max-w-7xl px-4 pb-14 pt-28 sm:px-6 lg:px-8">
            <p class="eyebrow text-safari-300">
                <a href="{{ route('add-ons.index') }}" class="hover:text-white">{{ __('Add-ons') }}</a>
                @if ($addOn->is_new)<x-new-badge class="ml-3 px-3 py-1" />@endif
            </p>
            <h1 class="mt-3 max-w-3xl font-display text-4xl font-semibold text-white sm:text-5xl">{{ $addOn->name }}</h1>
            @if ($addOn->tagline)
                <p class="mt-5 max-w-2xl text-lg text-white/85">{{ $addOn->tagline }}</p>
            @endif
        </div>
    </section>

    <div class="border-b border-safari-200 bg-safari-200/60">
        <dl class="mx-auto grid max-w-7xl grid-cols-2 gap-6 px-4 py-6 sm:px-6 md:grid-cols-4 lg:px-8">
            <div>
                <dt class="text-[11px] font-semibold uppercase tracking-wide text-safari-800">{{ __('Price') }}</dt>
                <dd class="mt-1 font-display text-base text-ink-900">{{ $price ? __(':price per person', ['price' => $price]) : __('Price on request') }}</dd>
            </div>
            @foreach ($keyFacts as $fact)
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-safari-800">{{ $fact['label'] }}</dt>
                    <dd class="mt-1 font-display text-base text-ink-900">{{ $fact['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>

    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-12 px-4 py-14 sm:px-6 lg:grid-cols-3 lg:px-8">
        <article class="lg:col-span-2">
            @if ($addOn->description)
                <div class="prose-content">{!! $addOn->description !!}</div>
            @endif

            @if ($inclusions)
                <h2 class="mt-12 font-display text-2xl font-semibold text-ink-900">{{ __('What’s Included') }}</h2>
                <ul class="mt-4 space-y-2 text-sm text-ink-700" data-add-on-included>
                    @foreach ($inclusions as $item)
                        <li class="flex gap-2"><span class="text-safari-600" aria-hidden="true">✓</span>{{ $item }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($gallery->isNotEmpty())
                <h2 class="mt-12 font-display text-2xl font-semibold text-ink-900">{{ __('Gallery') }}</h2>
                <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($gallery as $media)
                        <img src="{{ $media->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($media, $addOn->name) }}" loading="lazy" class="aspect-square rounded-lg object-cover">
                    @endforeach
                </div>
            @endif

            @if ($faqs)
                <h2 class="mt-12 font-display text-2xl font-semibold text-ink-900">{{ __('Frequently Asked Questions') }}</h2>
                <div class="mt-6 divide-y divide-safari-100 border-y border-safari-100">
                    @foreach ($faqs as $faq)
                        <details class="group py-4">
                            <summary class="cursor-pointer list-none font-display text-lg text-ink-900">{{ $faq['question'] }}</summary>
                            <p class="mt-3 text-[15px] leading-relaxed text-ink-700">{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            @endif
        </article>

        <aside class="lg:col-span-1">
            <div class="sticky top-28 rounded-2xl bg-espresso-950 p-6 text-white shadow-sm" data-add-on-card>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Add-on for any trip') }}</p>
                <h3 class="mt-2 font-display text-xl font-semibold">{{ __('Add this to your trip') }}</h3>
                <p class="mt-2 text-sm text-white/75">
                    {{ $price ? __(':price per person, added to any safari, Kilimanjaro climb or beach holiday.', ['price' => $price]) : __('Price on request, added to any safari, Kilimanjaro climb or beach holiday.') }}
                </p>
                <a href="{{ route('plan-safari').'?'.http_build_query(['add_ons' => [$addOn->id]]) }}" class="btn-solid mt-4 flex">{{ __('Add to My Trip') }}</a>
            </div>
        </aside>
    </div>

    @if ($others->isNotEmpty())
        <section class="bg-white py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 data-seo-ignore class="font-display text-2xl font-semibold text-ink-900 sm:text-3xl">{{ __('More Add-ons') }}</h2>
                <ul class="mt-6 flex flex-wrap gap-3">
                    @foreach ($others as $other)
                        <li><a href="{{ route('add-ons.show', $other->slug) }}" class="btn-outline">{{ $other->name }}</a></li>
                    @endforeach
                    <li><a href="{{ route('cycling.index') }}" class="btn-outline">{{ __('Guided Bike Rides') }}</a></li>
                </ul>
            </div>
        </section>
    @endif
</x-layout>

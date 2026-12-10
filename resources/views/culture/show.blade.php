@php
    $heroMedia = $culture->getFirstMedia('featured_image') ?: $culture->getFirstMedia('gallery');
    $gallery = $culture->getMedia('gallery');
    $keyFacts = array_values(array_filter((array) $culture->key_facts, fn ($fact) => is_array($fact) && filled($fact['label'] ?? null) && filled($fact['value'] ?? null)));
    $faqs = array_values(array_filter((array) $culture->faqs, fn ($faq) => is_array($faq) && filled($faq['question'] ?? null) && filled($faq['answer'] ?? null)));

    $jsonLd = collect([
        \App\Support\Seo::breadcrumbs([
            ['name' => __('Home'), 'url' => route('home')],
            ['name' => __('Cultures of Tanzania'), 'url' => route('culture.index')],
            ['name' => $culture->name, 'url' => $culture->seoCanonicalUrl()],
        ]),
        $faqs ? [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq) => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
            ], $faqs),
        ] : null,
    ])->filter()->map(fn (array $data) => view('components.json-ld', ['data' => $data])->render())->implode("\n");
@endphp

<x-layout
    :title="$culture->seoTitle()"
    :description="$culture->seoDescription()"
    :canonical="$culture->seoCanonicalUrl()"
    :noindex="$culture->noindex"
    :image="$culture->seoImageUrl()"
    :jsonLd="$jsonLd"
>
    <section class="relative isolate flex min-h-[70vh] items-end overflow-hidden bg-gradient-to-br from-safari-800 to-espresso-950">
        @if ($heroMedia)
            <img src="{{ $heroMedia->getUrl('hero') }}" alt="{{ \App\Support\Seo::altText($heroMedia, $culture->name) }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/30 to-espresso-950/10"></div>
        <div class="relative mx-auto w-full max-w-7xl px-4 pb-14 pt-28 sm:px-6 lg:px-8">
            <p class="eyebrow text-safari-300"><a href="{{ route('culture.index') }}" class="hover:text-white">{{ __('Cultures of Tanzania') }}</a></p>
            <h1 class="mt-3 max-w-3xl font-display text-4xl font-semibold text-white sm:text-6xl">{{ $culture->name }}</h1>
            @if ($culture->tagline)
                <p class="mt-5 max-w-2xl text-lg text-white/85">{{ $culture->tagline }}</p>
            @endif
        </div>
    </section>

    @if ($keyFacts)
        <div class="border-b border-safari-200 bg-safari-200/60">
            <dl class="mx-auto grid max-w-7xl grid-cols-2 gap-6 px-4 py-6 sm:px-6 md:grid-cols-4 lg:px-8">
                @foreach ($keyFacts as $fact)
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-safari-800">{{ $fact['label'] }}</dt>
                        <dd class="mt-1 font-display text-base text-ink-900">{{ $fact['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif

    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-12 px-4 py-14 sm:px-6 lg:grid-cols-3 lg:px-8">
        <article class="lg:col-span-2">
            @if ($culture->description)
                <div class="prose-content">{!! $culture->description !!}</div>
            @endif

            @if ($gallery->isNotEmpty())
                <h2 class="mt-12 font-display text-2xl font-semibold text-ink-900">{{ __('Gallery') }}</h2>
                <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($gallery as $media)
                        <img src="{{ $media->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($media, $culture->name) }}" loading="lazy" class="aspect-square rounded-lg object-cover">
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
            <div class="sticky top-28 space-y-4">
                <div class="rounded-2xl bg-espresso-950 p-6 text-white shadow-sm">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Cultural visit') }}</p>
                    <h3 class="mt-2 font-display text-xl font-semibold">{{ __('Meet the :people on your safari', ['people' => $culture->name]) }}</h3>
                    <p class="mt-2 text-sm text-white/75">{{ __('Tell us when you plan your trip and we will arrange the visit with the community.') }}</p>
                    <a href="{{ route('plan-safari').'?'.http_build_query(['experience' => __('Cultural Experiences'), 'culture' => $culture->name]) }}" class="btn-solid mt-4 flex">{{ __('Plan My Visit') }}</a>
                </div>

                @if ($culture->destinations->isNotEmpty())
                    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-safari-100">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-600">{{ __('Where to Meet Them') }}</p>
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($culture->destinations as $destination)
                                <li><a href="{{ route('destinations.show', $destination->slug) }}" class="text-safari-600 hover:text-safari-700">{{ $destination->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </aside>
    </div>

    @if ($others->isNotEmpty())
        <section class="bg-white py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="eyebrow">{{ __('Cultures of Tanzania') }}</p>
                <h2 data-seo-ignore class="mt-2 font-display text-2xl font-semibold text-ink-900 sm:text-3xl">{{ __('Meet More Peoples') }}</h2>
                <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    @foreach ($others as $other)
                        @php
                            $otherMedia = $other->getFirstMedia('featured_image');
                        @endphp
                        <a href="{{ route('culture.show', $other->slug) }}" data-seo-card class="group relative block aspect-[4/3] overflow-hidden bg-gradient-to-br from-safari-700 to-espresso-950">
                            @if ($otherMedia)
                                <img src="{{ $otherMedia->getUrl('card') }}" alt="{{ \App\Support\Seo::altText($otherMedia, $other->name) }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-espresso-950/85 to-transparent"></div>
                            <span class="absolute bottom-5 left-6 font-display text-2xl italic text-white">{{ $other->name }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layout>

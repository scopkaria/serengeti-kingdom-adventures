@php
    $zanzibarTour = \App\Models\Tour::where('type', 'zanzibar')->first();
    $znzHero = \App\Support\SiteImages::url('zanzibar_guide_hero', 'hero', $zanzibarTour?->getFirstMediaUrl('featured_image', 'hero'));
    $znzGallery = $zanzibarTour?->getMedia('gallery') ?? collect();
    $znzPhoto = fn (string $slot, int $fallback) => \App\Support\SiteImages::url($slot, 'hero', $znzGallery->get($fallback)?->getUrl('hero'));
@endphp

<section class="relative isolate flex min-h-[70vh] items-end overflow-hidden bg-espresso-950">
    @if ($znzHero)
        <img src="{{ $znzHero }}" alt="{{ __('Zanzibar beach') }}" class="absolute inset-0 h-full w-full object-cover">
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/40 to-espresso-950/10"></div>

    <div class="relative mx-auto w-full max-w-4xl px-4 pb-20 pt-32 text-center sm:px-6 lg:px-8">
        <p class="eyebrow justify-center text-safari-300">{{ __('Zanzibar, Tanzania') }}</p>
        <h1 class="mt-5 font-display text-4xl font-semibold leading-[1.1] text-white sm:text-5xl lg:text-6xl">
            {{ __('Indulge Your Spirit in Zanzibar') }}
        </h1>
        <p class="mx-auto mt-6 max-w-2xl text-lg text-white/85">
            {{ __('Just a short flight from mainland Tanzania, this island sanctuary blends heritage, luxury, and untouched beauty — every detail curated to elevate your escape.') }}
        </p>
        <div class="mt-9 flex flex-wrap justify-center gap-4">
            <a href="{{ route('zanzibar.index') }}" class="btn-solid">{{ __('Explore Zanzibar Tours') }}</a>
            <a href="{{ route('plan-safari') }}" class="btn-outline-light">{{ __('Plan Your Escape') }}</a>
        </div>
    </div>
</section>

@include('pages.partials.bespoke-lead')

<section class="mx-auto max-w-3xl px-4 py-16 text-center sm:px-6 lg:px-8">
    <p class="text-lg leading-relaxed text-ink-700">
        {{ __('Picture yourself unwinding on powder-soft white sands beneath swaying palms, the ocean breeze brushing gently across your skin. Days unfold slowly here — filled with warmth, tranquility, and the quiet rhythm of island life. This is more than a getaway. It is a sanctuary.') }}
    </p>
</section>

<x-split-section :image="$znzPhoto('zanzibar_ocean', 1)" :alt="__('Dhow sailing off Zanzibar')" :eyebrow="__('Ocean Adventures')">
    <h2 class="font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('Ocean Adventures & Island Experiences') }}</h2>
    <p class="mt-5 text-ink-700 leading-relaxed">
        {{ __('Zanzibar is a playground for both relaxation and adventure. Dive into crystal-clear waters for world-class snorkeling, where vibrant coral reefs and tropical marine life surround you. For thrill seekers, deep-sea fishing excursions offer unforgettable moments in the vast Indian Ocean.') }}
    </p>
    <p class="mt-4 text-ink-700 leading-relaxed">
        {{ __('Sail across the horizon on a traditional dhow, or witness the magic of dolphin migrations — an experience that brings you closer to nature in its purest form.') }}
    </p>
</x-split-section>

<x-split-section :image="$znzPhoto('zanzibar_culture', 3)" :alt="__('Stone Town, Zanzibar')" :eyebrow="__('Culture & Heritage')" reverse>
    <h2 class="font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('Culture, Heritage & Timeless Stories') }}</h2>
    <p class="mt-5 text-ink-700 leading-relaxed">
        {!! __('Step into history in the heart of <strong>Stone Town</strong>, a UNESCO World Heritage Site rich in Swahili, Arab, and Islamic influences. Wander through labyrinthine alleys lined with intricately carved wooden doors, historic minarets, and grand 19th-century buildings such as the iconic House of Wonders.') !!}
    </p>
    <p class="mt-4 text-ink-700 leading-relaxed">
        {{ __('Zanzibar’s past is deeply layered. Visit the former slave market, now home to an Anglican cathedral, where powerful monuments and preserved chambers tell stories of resilience and transformation. This is not just sightseeing — it is connection.') }}
    </p>
</x-split-section>

<x-split-section :image="$znzPhoto('zanzibar_nature', 5)" :alt="__('Jozani Forest, Zanzibar')" :eyebrow="__('Nature & Wildlife')">
    <h2 class="font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('Nature & Rare Wildlife Encounters') }}</h2>
    <p class="mt-5 text-ink-700 leading-relaxed">
        {!! __('Venture into the lush greenery of <strong>Jozani Forest</strong>, home to the rare and endangered Zanzibar Red Colobus monkey — found nowhere else on Earth. Walk along shaded forest trails as you discover a unique ecosystem filled with indigenous flora and fauna, offering a peaceful contrast to the coastal beauty.') !!}
    </p>
</x-split-section>

<x-split-section :image="$znzPhoto('zanzibar_spice', 7)" :alt="__('Spice farm, Zanzibar')" :eyebrow="__('The Spice Island')" reverse>
    <h2 class="font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('The Spice Island Experience') }}</h2>
    <p class="mt-5 text-ink-700 leading-relaxed">
        {!! __('Zanzibar is famously known as the <strong>Spice Island</strong>, a legacy that continues to define its culture and economy. Explore aromatic spice farms where cloves, cinnamon, nutmeg, and black pepper are cultivated alongside vanilla, saffron, and cardamom.') !!}
    </p>
    <p class="mt-4 text-ink-700 leading-relaxed">
        {{ __('Engage your senses, learn the stories behind each spice, and enjoy the vibrant energy of local markets — where bargaining becomes part of the experience and every purchase carries a memory.') }}
    </p>
</x-split-section>

<section class="bg-safari-50 py-20">
    <div class="mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8">
        <p class="eyebrow justify-center">{{ __('Why Choose Us') }}</p>
        <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ __('Why Choose Serengeti Kingdom Adventures for Zanzibar?') }}</h2>
        <ul class="mx-auto mt-10 grid max-w-2xl gap-4 text-left sm:grid-cols-2">
            @foreach ([
                __('Tailor-made luxury itineraries'),
                __('Exclusive beachfront accommodations'),
                __('Seamless travel planning & concierge service'),
                __('Authentic cultural and nature experiences'),
                __('Trusted expertise in East African travel'),
            ] as $item)
                <li class="flex items-start gap-3 text-ink-700">
                    <x-check-icon class="mt-0.5 h-5 w-5 flex-shrink-0 text-safari-600" />
                    <span>{!! $item !!}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<x-cta-banner :title="__('Ready for Your Zanzibar Escape?')" :button-text="__('Explore Zanzibar Tours')" :button-url="route('zanzibar.index')">
    {{ __('Combine beach, culture, and adventure — or pair it with a mainland safari for the ultimate Tanzania journey.') }}
</x-cta-banner>

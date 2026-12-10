@props([
    'image' => null,
    'eyebrow' => null,
    'title',
    'buttonText' => null,
    'buttonUrl' => null,
    'alt' => null,
])

<section class="relative isolate overflow-hidden bg-espresso-950">
    @if ($image)
        <img src="{{ $image }}" alt="{{ $alt ?? $title }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-50">
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/50 to-espresso-950/20"></div>

    <div class="relative mx-auto max-w-3xl px-6 py-28 text-center sm:px-8 lg:py-40">
        @if ($eyebrow)
            <p class="label-caps text-safari-300">{{ $eyebrow }}</p>
        @endif
        <h2 class="heading-xl mt-6 text-white">{{ $title }}</h2>
        @if ($slot->isNotEmpty())
            <div class="mt-8 text-lg font-light leading-relaxed text-white/85">{{ $slot }}</div>
        @endif
        @if ($buttonUrl)
            <a href="{{ $buttonUrl }}" class="btn-outline-light mt-10 inline-flex">
                {{ $buttonText }}
            </a>
        @endif
    </div>
</section>

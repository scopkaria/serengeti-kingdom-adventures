@props([
    'image' => null,
    'alt' => '',
    'reverse' => false,
    'eyebrow' => null,
    'bg' => 'transparent',
])

<section class="{{ $bg === 'white' ? 'bg-white' : '' }}">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <div class="grid items-center gap-12 lg:grid-cols-2">
            <div class="{{ $reverse ? 'lg:order-2' : '' }}">
                @if ($image)
                    <img src="{{ $image }}" alt="{{ $alt }}" loading="lazy" class="aspect-[4/3] w-full rounded-2xl object-cover shadow-sm">
                @endif
            </div>
            <div class="{{ $reverse ? 'lg:order-1' : '' }}">
                @if ($eyebrow)
                    <p class="eyebrow mb-3">{{ $eyebrow }}</p>
                @endif
                {{ $slot }}
            </div>
        </div>
    </div>
</section>

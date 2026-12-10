@props([
    // A ManageListingPage subclass and the hero's key prefix, e.g. ManageBlogPage::class and "blog".
    'page',
    'prefix',
    'image' => null,
    'crumb',
])

@php
    $heading = $page::copy("{$prefix}_hero_heading");
@endphp

<section class="relative isolate flex min-h-[55vh] items-end overflow-hidden bg-espresso-950">
    @if ($image)
        <img src="{{ $image }}" alt="{{ $heading }}" class="absolute inset-0 h-full w-full object-cover">
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/50 to-espresso-950/10"></div>

    <div class="relative mx-auto w-full max-w-7xl px-4 pb-16 pt-24 sm:px-6 lg:px-8">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
            <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
            <span class="mx-2">/</span>
            <span class="text-safari-300">{{ $crumb }}</span>
        </nav>
        <p class="mt-6 text-xs font-semibold uppercase tracking-[0.18em] text-safari-300">{{ $page::copy("{$prefix}_hero_eyebrow") }}</p>
        <h1 class="mt-3 max-w-3xl font-display text-4xl font-semibold leading-[1.05] text-white sm:text-5xl lg:text-6xl">
            {{ $heading }}
        </h1>
        <div class="mt-5 h-px w-16 bg-safari-400"></div>
        <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/85">
            {{ $page::copy("{$prefix}_hero_text") }}
        </p>
        @if (! $slot->isEmpty())
            <div class="mt-8 flex flex-wrap gap-4">
                {{ $slot }}
            </div>
        @endif
    </div>
</section>

@props([
    // A ManageListingPage subclass and the key prefix, e.g. ManageToursPages::class and "tours_safari".
    'page',
    'prefix',
])

@php
    $heading = $page::copy("{$prefix}_body_heading");
    $body = $page::copy("{$prefix}_body");
@endphp

@if (filled(strip_tags((string) $body)))
    <section class="border-t border-safari-100 bg-white py-16 lg:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            @if ($heading)
                <h2 class="font-display text-3xl font-semibold text-ink-900 sm:text-4xl">{{ $heading }}</h2>
                <div class="mt-4 h-px w-16 bg-safari-400"></div>
            @endif
            <div class="prose-content mt-8">
                {!! $body !!}
            </div>
        </div>
    </section>
@endif

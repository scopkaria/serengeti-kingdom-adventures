{{-- The opening line of a bespoke page: the first paragraph of its text in the admin. --}}
@php
    $lead = \App\Support\PageDocument::lead($page->body);
@endphp

@if ($lead)
    <section class="bg-white">
        <div class="mx-auto max-w-3xl px-6 pt-14 text-center sm:px-8 lg:pt-20">
            <p class="font-display text-xl italic leading-relaxed text-ink-800 sm:text-2xl">{{ $lead }}</p>
        </div>
    </section>
@endif

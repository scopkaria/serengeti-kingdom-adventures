{{-- Practical Info hub: one card per guide (App\Support\PracticalInfo), quick facts and help. --}}
@php
    $topics = \App\Support\PracticalInfo::topics();
    $guides = \App\Support\PracticalInfo::pages();

    $quickFacts = [
        ['icon' => 'paper-airplane', 'label' => __('Main airport'), 'value' => __('Kilimanjaro International (JRO)')],
        ['icon' => 'banknotes', 'label' => __('Currency'), 'value' => __('Tanzanian Shilling; US$ widely accepted')],
        ['icon' => 'sparkles', 'label' => __('Plugs'), 'value' => __('Type G, 230V')],
        ['icon' => 'calendar', 'label' => __('Time zone'), 'value' => __('East Africa Time, UTC+3')],
        ['icon' => 'chat-bubble', 'label' => __('Languages'), 'value' => __('Swahili and English')],
    ];
@endphp

<section class="relative isolate flex min-h-[55vh] items-end overflow-hidden bg-espresso-950">
    @if ($heroImage)
        <img src="{{ $heroImage }}" alt="{{ $heroAlt }}" class="absolute inset-0 h-full w-full object-cover">
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/60 to-espresso-950/20"></div>

    <div class="relative mx-auto w-full max-w-7xl px-4 pb-16 pt-28 sm:px-6 lg:px-8">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
            <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
            <span class="mx-2">/</span>
            <span class="text-safari-300">{{ $page->title }}</span>
        </nav>
        <p class="mt-6 text-xs font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Before You Travel') }}</p>
        <h1 class="heading-hero mt-3 max-w-3xl text-white">{{ $page->title }}</h1>
        <div class="mt-5 h-px w-16 bg-safari-400"></div>
        <div class="mt-6 max-w-2xl text-lg leading-relaxed text-white/85 [&_p]:m-0">{!! \App\Support\PageDocument::withoutLead($page->body) !!}</div>
    </div>
</section>

@include('pages.partials.bespoke-lead')

{{-- Quick facts --}}
<section class="border-b border-safari-100 bg-safari-50">
    <dl class="mx-auto grid max-w-7xl grid-cols-2 gap-x-6 gap-y-6 px-4 py-8 sm:px-6 md:grid-cols-3 lg:grid-cols-5 lg:px-8">
        @foreach ($quickFacts as $fact)
            <div class="flex items-start gap-3">
                <x-feature-icon :name="$fact['icon']" class="mt-0.5 h-5 w-5 flex-shrink-0 text-safari-600" />
                <div>
                    <dt class="label-caps text-safari-700">{{ $fact['label'] }}</dt>
                    <dd class="mt-1 text-[15px] leading-snug text-ink-900">{{ $fact['value'] }}</dd>
                </div>
            </div>
        @endforeach
    </dl>
</section>

{{-- Guides --}}
<section class="section-pad bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="label-caps text-safari-600">{{ __('Practical Info') }}</p>
            <h2 class="heading-lg mt-3 text-ink-900">{{ __('Everything You Need to Know') }}</h2>
        </div>

        <div class="mt-12 grid gap-px overflow-hidden rounded-sm bg-safari-100 ring-1 ring-safari-100 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($guides as $guide)
                <a href="{{ route('pages.show', $guide->slug) }}" class="group flex flex-col bg-white p-7 transition hover:bg-safari-50 sm:p-8">
                    <span class="flex h-12 w-12 items-center justify-center rounded-sm bg-safari-50 text-safari-700 transition group-hover:bg-safari-600 group-hover:text-white">
                        <x-feature-icon :name="$topics[$guide->slug]['icon']" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-5 font-display text-xl font-semibold text-ink-900">{{ $guide->title }}</h3>
                    <p class="mt-2 flex-1 text-[15px] leading-relaxed text-ink-700">{{ $topics[$guide->slug]['summary'] }}</p>
                    <span class="mt-5 text-xs font-semibold uppercase tracking-[0.14em] text-safari-600 group-hover:text-safari-700">{{ __('Read more') }} <span aria-hidden="true">&rarr;</span></span>
                </a>
            @endforeach
        </div>

        <div class="mt-14 grid gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <h2 class="font-display text-2xl font-semibold text-ink-900">{{ __('Still have a question?') }}</h2>
                <p class="mt-3 max-w-xl text-ink-700">{{ __('Our team plans every trip personally and is happy to help with anything not covered here, from flight connections to dietary needs.') }}</p>
            </div>
            @include('pages.partials.help-card')
        </div>
    </div>
</section>

<x-cta-banner :title="__('Ready to Plan Your Safari?')">
    {{ __('Our Tanzania-based team will design a private itinerary around your dates, interests and budget.') }}
</x-cta-banner>

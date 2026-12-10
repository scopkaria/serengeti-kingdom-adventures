@props([
    'title',
    'buttonText' => 'Plan Your Safari',
    'buttonUrl' => null,
])

<section class="border-y border-safari-100 bg-safari-100/60" data-seo-ignore>
    <div class="mx-auto max-w-4xl px-6 py-20 text-center sm:px-8 lg:py-24">
        <h2 class="heading-lg text-ink-900">{{ $title }}</h2>
        @if ($slot->isNotEmpty())
            <p class="mx-auto mt-6 max-w-2xl text-[17px] font-light leading-relaxed text-ink-700">{{ $slot }}</p>
        @endif
        <a href="{{ $buttonUrl ?? route('plan-safari') }}" class="btn-dark mt-10 inline-flex">
            {{ $buttonText }}
        </a>
    </div>
</section>

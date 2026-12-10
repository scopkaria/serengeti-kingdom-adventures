@php
    $promotion = \App\Models\Promotion::current();
@endphp

@if ($promotion)
    {{-- The running promotion with the highest priority; when it opens is decided in resources/js/popups.js. --}}
    <div
        data-promotion-popup="{{ $promotion->id }}"
        data-popup
        data-delay="{{ $promotion->delay_seconds }}"
        data-frequency-hours="{{ $promotion->frequency_hours }}"
        class="group fixed inset-0 z-[85] flex items-end justify-center sm:items-center sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="promotion-popup-title"
        hidden
    >
        <div data-popup-close class="absolute inset-0 bg-espresso-950/70 opacity-0 backdrop-blur-sm transition duration-300 group-data-[open]:opacity-100"></div>

        <div class="relative max-h-[92vh] w-full max-w-2xl translate-y-8 overflow-y-auto bg-white opacity-0 shadow-2xl transition duration-500 ease-out group-data-[open]:translate-y-0 group-data-[open]:opacity-100 sm:rounded-sm">
            <button type="button" data-popup-close class="absolute right-3 top-3 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-ink-800 shadow ring-1 ring-black/5 transition hover:bg-white" aria-label="{{ __('Close') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" class="h-5 w-5" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" /></svg>
            </button>

            <div class="relative aspect-[16/9] bg-espresso-900">
                <img data-popup-src="{{ $promotion->imageUrl('hero') }}" alt="{{ $promotion->title }}" class="absolute inset-0 h-full w-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-espresso-950/80 via-espresso-950/10 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-6 sm:p-8">
                    @if ($promotion->eyebrow)
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-safari-200">{{ $promotion->eyebrow }}</p>
                    @endif
                    <h2 id="promotion-popup-title" class="mt-2 font-display text-3xl font-normal leading-tight text-white sm:text-4xl">{{ $promotion->title }}</h2>
                </div>
            </div>

            <div class="p-6 sm:p-8">
                @if ($promotion->text)
                    <p class="text-[15px] leading-relaxed text-ink-700">{{ $promotion->text }}</p>
                @endif

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
                    @if ($promotion->button_url)
                        <a href="{{ \App\Support\Locales::localizeUrl($promotion->button_url, app()->getLocale()) }}" data-popup-cta class="btn-solid">{{ $promotion->button_text ?: __('Find Out More') }}</a>
                    @endif
                    <button type="button" data-popup-close class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-600 transition hover:text-ink-900">{{ __('Maybe later') }}</button>
                </div>
            </div>
        </div>
    </div>
@endif

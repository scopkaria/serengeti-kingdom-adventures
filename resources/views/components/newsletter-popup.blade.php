@php
    $image = \App\Support\SiteImages::url('newsletter_popup', 'card')
        ?: \App\Models\Destination::query()->where('slug', 'southern-serengeti')->first()?->getFirstMediaUrl('gallery', 'card')
        ?: \App\Models\Setting::branding()->getFirstMediaUrl('home_hero', 'card');
@endphp

{{-- Newsletter sign-up popup; when it opens is decided in resources/js/popups.js. --}}
<div
    data-newsletter-popup
    data-popup
    data-delay="{{ max(0, (int) \App\Models\Setting::get('newsletter_popup_delay', 25)) }}"
    data-frequency-days="{{ max(1, (int) \App\Models\Setting::get('newsletter_popup_frequency_days', 7)) }}"
    class="group fixed inset-0 z-[85] flex items-end justify-center sm:items-center sm:p-6"
    role="dialog"
    aria-modal="true"
    aria-labelledby="newsletter-popup-title"
    hidden
>
    <div data-popup-close class="absolute inset-0 bg-espresso-950/70 opacity-0 backdrop-blur-sm transition duration-300 group-data-[open]:opacity-100"></div>

    <div class="relative grid max-h-[92vh] w-full max-w-3xl translate-y-8 overflow-y-auto bg-white opacity-0 shadow-2xl transition duration-500 ease-out group-data-[open]:translate-y-0 group-data-[open]:opacity-100 sm:grid-cols-[0.95fr_1.05fr] sm:rounded-sm">
        <button type="button" data-popup-close class="absolute right-3 top-3 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-ink-800 shadow ring-1 ring-black/5 transition hover:bg-white" aria-label="{{ __('Close') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" class="h-5 w-5" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" /></svg>
        </button>

        <div class="relative h-36 bg-espresso-900 sm:h-auto sm:min-h-[26rem]">
            @if ($image)
                <img data-popup-src="{{ $image }}" alt="" class="absolute inset-0 h-full w-full object-cover">
            @endif
            <div class="absolute inset-0 bg-gradient-to-t from-espresso-950/70 via-transparent to-transparent"></div>
            <p class="absolute bottom-4 left-5 right-5 font-display text-lg italic text-white sm:bottom-6 sm:left-7">{{ __('“Extraordinary Tanzania, Perfectly Curated.”') }}</p>
        </div>

        <div class="p-7 sm:p-10">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-safari-600">{{ __('Our Newsletter') }}</p>
            <h2 id="newsletter-popup-title" class="mt-3 font-display text-3xl font-normal leading-tight text-ink-900">{{ \App\Models\Setting::copy('newsletter_popup_title', \App\Filament\Pages\EmailMarketingSettings::DEFAULT_POPUP_TITLE) }}</h2>
            <p class="mt-3 text-[15px] leading-relaxed text-ink-700">{{ \App\Models\Setting::copy('newsletter_popup_text', \App\Filament\Pages\EmailMarketingSettings::DEFAULT_POPUP_TEXT) }}</p>

            <x-newsletter-form source="popup" class="mt-6" />
        </div>
    </div>
</div>

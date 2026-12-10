@php
    use App\Models\Setting;

    $trackers = array_filter([
        'ga4' => Setting::get('ga4_measurement_id'),
        'gtm' => Setting::get('gtm_container_id'),
        'pixel' => Setting::get('meta_pixel_id'),
    ]);
    $message = Setting::copy('consent_message', \App\Filament\Pages\SeoSettings::DEFAULT_CONSENT_MESSAGE);
    $logoUrl = Setting::logoUrl();
    $privacyUrl = route('pages.show', 'privacy-policy');

    // The kinds of cookie a visitor can allow; "necessary" cannot be switched off.
    $categories = [
        'necessary' => [__('Necessary'), __('Needed for the site to work: security, your language and your wishlist sign-in. They do not store anything that identifies you.')],
        'functional' => [__('Functional'), __('Let videos from Instagram and YouTube play on our pages straight away. Without them, each video waits until you press play.')],
        'analytics' => [__('Analytics'), __('Help us understand how visitors use the site, such as which pages are read and where visitors come from (Google Analytics).')],
        'marketing' => [__('Advertising'), __('Measure the results of our advertising and show you relevant adverts on other sites (Google Ads, Meta).')],
    ];
@endphp

{{--
    Cookie consent (same HTML for every visitor, so it is safe in the page cache): a short
    banner, and a preferences window with a switch for each kind of cookie. Hidden until
    resources/js/consent.js finds no saved choice. Tags load only after the visitor allows
    them (Google Consent Mode v2, "basic" mode).
--}}
<div id="cookie-consent" data-consent data-trackers="{{ json_encode((object) $trackers) }}" data-seo-ignore>
    {{-- The banner --}}
    <div
        data-consent-banner
        role="dialog"
        aria-modal="false"
        aria-labelledby="cookie-consent-title"
        aria-describedby="cookie-consent-text"
        hidden
        class="fixed inset-x-3 bottom-3 z-[80] sm:inset-x-auto sm:bottom-5 sm:left-5 sm:w-[36rem] sm:max-w-[calc(100vw-2.5rem)]"
    >
        <div class="relative flex gap-5 rounded-xl border border-safari-200 bg-white p-5 shadow-2xl shadow-espresso-950/20 sm:p-6">
            <button type="button" data-consent-close class="absolute right-3 top-3 flex h-8 w-8 items-center justify-center rounded-full text-ink-500 transition hover:bg-safari-50 hover:text-ink-900" aria-label="{{ __('Close: only necessary cookies') }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" /></svg>
            </button>
            @if ($logoUrl)
                <div class="hidden w-28 flex-shrink-0 items-center justify-center sm:flex">
                    <img src="{{ $logoUrl }}" alt="" class="max-h-20 w-full object-contain">
                </div>
            @endif
            <div class="min-w-0 flex-1">
                <p id="cookie-consent-title" class="pr-8 font-display text-xl font-semibold text-ink-900">{{ __('This website uses cookies') }}</p>
                <p id="cookie-consent-text" class="mt-2 text-sm leading-relaxed text-ink-600">
                    {{ $message }}
                    <a href="{{ $privacyUrl }}" class="font-semibold text-ink-900 underline underline-offset-2 hover:text-safari-700">{{ __('Read more') }}</a>
                </p>
                <div class="mt-4 grid grid-cols-3 gap-2">
                    <button type="button" data-consent-preferences class="rounded-sm border-2 border-ink-900 px-2 py-2.5 text-xs font-semibold text-ink-900 transition hover:bg-safari-50 sm:text-sm">{{ __('Preferences') }}</button>
                    <button type="button" data-consent-reject class="rounded-sm bg-ink-900 px-2 py-2.5 text-xs font-semibold text-white transition hover:bg-espresso-950 sm:text-sm">{{ __('Reject') }}</button>
                    <button type="button" data-consent-accept class="rounded-sm bg-ink-900 px-2 py-2.5 text-xs font-semibold text-white transition hover:bg-espresso-950 sm:text-sm">{{ __('Accept') }}</button>
                </div>
            </div>
        </div>
    </div>

    {{-- The preferences window --}}
    <div data-consent-modal hidden class="fixed inset-0 z-[90] flex items-end justify-center bg-espresso-950/60 p-0 backdrop-blur-sm sm:items-center sm:p-6">
        <div role="dialog" aria-modal="true" aria-labelledby="cookie-preferences-title" class="flex max-h-[92vh] w-full max-w-3xl flex-col rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
            <div class="flex items-center justify-between border-b border-safari-100 px-6 py-5">
                <p id="cookie-preferences-title" class="font-display text-2xl font-semibold text-ink-900">{{ __('Privacy Preferences') }}</p>
                <button type="button" data-consent-modal-close class="flex h-9 w-9 items-center justify-center rounded-sm border border-safari-200 text-ink-600 transition hover:border-ink-900 hover:text-ink-900" aria-label="{{ __('Close') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" /></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-6 py-5">
                <div class="space-y-3 text-sm leading-relaxed text-ink-700">
                    <p>{{ __('Our website uses cookies to make your visit work and to make it better. Necessary cookies are always on, because the site cannot work without them.') }}</p>
                    <p>{{ __('We also use cookies from other companies to play videos, to see how the site is used and to measure our advertising. They are only set if you allow them, and you can change your choice at any time from “Cookie settings” at the foot of every page.') }}</p>
                    <p><a href="{{ $privacyUrl }}" class="font-semibold text-safari-700 underline underline-offset-2">{{ __('Privacy Policy') }}</a></p>
                </div>

                <div class="mt-5 divide-y divide-safari-100 border-y border-safari-100">
                    @foreach ($categories as $key => [$label, $description])
                        <div class="relative py-4">
                            <details class="group" @if ($key === 'necessary') open @endif>
                                <summary class="flex cursor-pointer list-none items-center gap-3 pr-32">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 flex-shrink-0 text-ink-500 transition group-open:rotate-90" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    <span class="font-semibold text-ink-900">{{ $label }}</span>
                                </summary>
                                <p class="mt-3 pl-7 text-sm leading-relaxed text-ink-600">{{ $description }}</p>
                            </details>
                            <div class="absolute right-0 top-3.5">
                                @if ($key === 'necessary')
                                    <span class="text-sm font-semibold text-[#2b8a3e]">{{ __('Always active') }}</span>
                                @else
                                    {{-- A switch: the checkbox is visually hidden but is still the control. --}}
                                    <label class="relative inline-flex cursor-pointer items-center">
                                        <input type="checkbox" data-consent-category="{{ $key }}" class="peer sr-only" aria-label="{{ __('Allow :category cookies', ['category' => $label]) }}">
                                        <span class="h-7 w-12 rounded-full bg-safari-200 transition peer-checked:bg-[#2b8a3e] peer-focus-visible:ring-2 peer-focus-visible:ring-safari-500 peer-focus-visible:ring-offset-2"></span>
                                        <span class="absolute left-1 top-1 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                                    </label>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2 border-t border-safari-100 px-6 py-5 sm:grid-cols-3">
                <button type="button" data-consent-reject class="rounded-sm bg-ink-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-espresso-950">{{ __('Reject') }}</button>
                <button type="button" data-consent-save class="rounded-sm border-2 border-[#2b8a3e] px-4 py-3 text-sm font-semibold text-[#2b8a3e] transition hover:bg-[#2b8a3e]/5">{{ __('Save my preferences') }}</button>
                <button type="button" data-consent-accept class="rounded-sm bg-ink-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-espresso-950">{{ __('Accept') }}</button>
            </div>
        </div>
    </div>
</div>

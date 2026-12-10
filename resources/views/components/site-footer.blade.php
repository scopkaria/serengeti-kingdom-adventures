@php
    $numbers = \App\Support\ContactNumbers::all();
    $whatsappUrl = \App\Support\ContactNumbers::whatsappUrl();
    $email = \App\Models\Setting::get('contact_email', 'info@serengetikingdomadventures.com');
    $address = \App\Models\Setting::get('address', __('Arusha, Tanzania'));
    $logoUrl = \App\Models\Setting::logoUrl();

    // Only link to pages that exist and are published.
    $publishedPages = \App\Models\Page::query()->where('is_published', true)->pluck('slug')->all();
    $pageLink = fn (string $slug, string $label) => in_array($slug, $publishedPages, true) ? [$label, route('pages.show', $slug)] : null;


    $footerDestinations = \App\Models\Destination::query()
        ->where('is_published', true)
        ->orderByDesc('is_featured')
        ->orderBy('name')
        ->limit(6)
        ->get(['name', 'slug']);

    $columns = [
        'Experiences' => [
            [__('Safari Tours'), route('tours.index')],
            [__('Kilimanjaro Trekking'), route('trekking.index')],
            [__('Mountains'), route('mountains.index')],
            [__('Zanzibar Holidays'), route('zanzibar.index')],
            [__('Accommodation'), route('accommodation.index')],
            [__('Plan Your Safari'), route('plan-safari')],
        ],
        'Destinations' => $footerDestinations
            ->map(fn ($destination) => [$destination->name, route('destinations.show', $destination->slug)])
            ->push([__('All Destinations'), route('destinations.index')])
            ->all(),
        'Useful Links' => array_values(array_filter([
            $pageLink('about-us', __('About Us')),
            [__('Safari Blog'), route('blog.index')],
            $pageLink('charity', __('Charity & Impact')),
            $pageLink(\App\Support\PracticalInfo::HUB, __('Practical Info')),
            $pageLink('frequently-asked-questions', __('FAQs')),
            $pageLink('contact-us', __('Contact Us')),
        ])),
    ];

    $chevron = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5 text-safari-400 transition duration-300 lg:hidden" :class="open && \'rotate-180\'"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>';
    $heading = 'flex w-full items-center justify-between py-4 text-left text-xs font-semibold uppercase tracking-[0.2em] text-safari-400 lg:pointer-events-none lg:py-0';
    // Collapsed on phones and tablets, always open from lg up; animates via grid rows.
    $panel = 'grid transition-all duration-300 lg:grid-rows-[1fr]';
@endphp

<footer class="bg-espresso-950 text-safari-100">
    <div class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8 lg:pt-20">
        <div class="grid gap-10 lg:grid-cols-12 lg:gap-8">
            {{-- Brand --}}
            <div class="lg:col-span-4">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                    <a href="{{ route('home') }}" class="inline-block rounded-2xl bg-safari-50 px-5 py-4" aria-label="{{ __('Serengeti Kingdom Adventures home') }}">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ __('Serengeti Kingdom Adventures') }}" class="h-14 w-auto" loading="lazy">
                        @else
                            <span class="font-display text-lg font-semibold uppercase tracking-[0.18em] text-ink-900">{{ __('Serengeti Kingdom Adventures') }}</span>
                        @endif
                    </a>
                </div>
                <p class="mt-6 max-w-sm text-[15px] leading-relaxed text-safari-200">
                    {{ __('A Tanzanian safari company based in Arusha. We design private safaris, Kilimanjaro climbs and Zanzibar escapes with local guides who know the wild kingdom of northern Tanzania inside out.') }}
                </p>
                <p class="mt-5 font-display text-lg italic text-safari-300">{{ __('“Into the Kingdom of the Wild.”') }}</p>

                <x-social-links class="mt-6" />
            </div>

            {{-- Link columns: tap to expand on phones and tablets --}}
            <div class="grid border-y border-white/10 lg:col-span-8 lg:grid-cols-[1fr_1fr_1fr_1.35fr] lg:gap-8 lg:border-0">
                @foreach ($columns as $title => $links)
                    <div x-data="{ open: false }" class="border-b border-white/10 last:border-0 lg:border-0">
                        <button type="button" @click="open = !open" class="{{ $heading }}" :aria-expanded="open.toString()">
                            {{ $title }} {!! $chevron !!}
                        </button>
                        <div class="{{ $panel }}" :class="open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
                            <ul class="space-y-3 overflow-hidden text-[15px] text-safari-200 lg:mt-5">
                                @foreach ($links as [$label, $url])
                                    <li @class(['pb-4' => $loop->last, 'lg:pb-0' => $loop->last])>
                                        <a href="{{ $url }}" class="transition hover:text-white {{ $loop->last && $title === 'Destinations' ? 'font-semibold text-safari-300' : '' }}">{{ $label }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endforeach

                <div x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="{{ $heading }}" :aria-expanded="open.toString()">
                        {{ __('Contact') }} {!! $chevron !!}
                    </button>
                    <div class="{{ $panel }}" :class="open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
                        <ul class="space-y-4 overflow-hidden text-[15px] text-safari-200 lg:mt-5">
                            <li class="flex gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="mt-0.5 h-4 w-4 flex-shrink-0 text-safari-400"><path fill-rule="evenodd" d="M9.69 18.933l.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 00.281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 103 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 002.273 1.765 11.842 11.842 0 00.976.544l.062.029.018.008.006.003zM10 11.25a2.25 2.25 0 100-4.5 2.25 2.25 0 000 4.5z" clip-rule="evenodd" /></svg>
                                {{ $address }}
                            </li>
                            @foreach ($numbers as $number)
                                <li>
                                    <a href="{{ $number['tel'] }}" class="flex gap-3 transition hover:text-white">
                                        <x-flag :code="$number['flag']" class="mt-1" />
                                        <span>
                                            <span class="block {{ $loop->first ? 'font-semibold text-white' : '' }}">{{ $number['number'] }}</span>
                                            <span class="block text-xs text-safari-300">{{ $number['caption'] }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                            <li>
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="flex gap-3 transition hover:text-white">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="mt-0.5 h-4 w-4 flex-shrink-0 text-safari-400"><path d="M12.05 0C5.5 0 .16 5.34.16 11.89c0 2.1.55 4.14 1.59 5.95L.06 24l6.3-1.65a11.88 11.88 0 005.69 1.45h.01c6.55 0 11.89-5.34 11.89-11.9 0-3.17-1.24-6.16-3.48-8.4A11.82 11.82 0 0012.05 0zm0 21.79h-.01a9.87 9.87 0 01-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 01-1.51-5.26c0-5.45 4.44-9.88 9.89-9.88 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 012.89 6.99c0 5.45-4.44 9.88-9.88 9.88zm5.42-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.39-1.47-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.07c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35z"/></svg>
                                    {{ __('WhatsApp Us') }}
                                </a>
                            </li>
                            <li class="pb-4 lg:pb-0">
                                <a href="mailto:{{ $email }}" class="flex gap-3 break-words transition hover:text-white">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="mt-0.5 h-4 w-4 flex-shrink-0 text-safari-400"><path d="M3 4a2 2 0 00-2 2v1.161l8.441 4.221a1.25 1.25 0 001.118 0L19 7.162V6a2 2 0 00-2-2H3z" /><path d="M19 8.839l-7.77 3.885a2.75 2.75 0 01-2.46 0L1 8.839V14a2 2 0 002 2h14a2 2 0 002-2V8.839z" /></svg>
                                    <span class="min-w-0">{!! str_replace('@', '@<wbr>', e($email)) !!}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- Newsletter --}}
        <div class="mt-12 grid gap-6 border-t border-white/10 pt-10 lg:grid-cols-12 lg:items-center lg:gap-8">
            <div class="lg:col-span-5">
                <p class="font-display text-xl font-semibold text-white sm:text-2xl">{{ __('Stories from the wild, in your inbox') }}</p>
                <p class="mt-1 text-sm text-safari-200">{{ __('New journeys, seasonal offers and news from our guides, a few times a month.') }}</p>
            </div>
            <x-newsletter-form source="footer" tone="dark" class="lg:col-span-7" />
        </div>

        {{-- Plan strip --}}
        <div class="mt-12 flex flex-col items-start justify-between gap-6 rounded-2xl bg-white/5 p-6 ring-1 ring-white/10 sm:flex-row sm:items-center sm:p-8">
            <div>
                <p class="font-display text-xl font-semibold text-white sm:text-2xl">{{ __('Ready to plan your Tanzania adventure?') }}</p>
                <p class="mt-1 text-sm text-safari-200">{{ __('Speak with our Tanzania-based safari experts and we’ll design every detail around you.') }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Plan Your Safari') }}</a>
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn-outline-light">{{ __('WhatsApp Us') }}</a>
            </div>
        </div>

        {{-- Bottom bar --}}
        <div class="mt-12 flex flex-col gap-4 border-t border-white/10 py-8 text-[13px] text-safari-300 lg:flex-row lg:items-center lg:justify-between">
            <p>&copy; {{ now()->year }} Serengeti Kingdom Adventures. {{ __('All rights reserved.') }}</p>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <a href="{{ route('pages.show', 'privacy-policy') }}" class="transition hover:text-white">{{ __('Privacy Policy') }}</a>
                <a href="{{ route('pages.show', 'terms-conditions') }}" class="transition hover:text-white">{{ __('Terms & Conditions') }}</a>
                <button type="button" data-consent-open class="transition hover:text-white">{{ __('Cookie settings') }}</button>
                <a href="{{ route('sitemap') }}" class="transition hover:text-white">{{ __('Sitemap') }}</a>
            </div>
            <p>
                {{ __('Designed & developed by') }}
                <a href="https://twncolors.com" target="_blank" rel="noopener" class="font-semibold text-safari-200 underline-offset-4 transition hover:text-white hover:underline">{{ __('Town Colors') }}</a>
            </p>
        </div>
    </div>
</footer>

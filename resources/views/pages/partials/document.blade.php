{{-- Shared layout for text pages (Terms, Privacy, Travel Information, FAQs, …), built from App\Support\PageDocument. --}}
@php
    $meta = [
        'terms-conditions' => ['eyebrow' => __('Booking Terms'), 'legal' => true, 'subtitle' => __('The terms that apply to every safari, trek and holiday booked with Serengeti Kingdom Adventures, including deposits, payments, cancellations and conduct on safari.')],
        'privacy-policy' => ['eyebrow' => __('Your Privacy'), 'legal' => true, 'subtitle' => __('How we collect, use and protect your personal information when you plan and book your trip with us.')],
        'travel-information' => ['eyebrow' => __('Travel Guide'), 'subtitle' => __('Visas, vaccinations, money, tipping, packing and more: what you need to know before your Tanzania safari.')],
        'frequently-asked-questions' => ['eyebrow' => __('Help Centre'), 'subtitle' => __('Answers to the questions our guests ask most about booking, prices, lodges, wildlife, health and travelling in Tanzania.')],
    ][$page->slug] ?? (\App\Support\PracticalInfo::includes($page->slug)
        ? ['eyebrow' => __('Practical Info'), 'subtitle' => \App\Support\PracticalInfo::topics()[$page->slug]['summary']]
        : ['eyebrow' => __('Information'), 'subtitle' => null]);

    $questionCount = count($document->allQuestions());

    // Guides in the Practical Info section link back to the hub and to each other.
    $isPracticalGuide = \App\Support\PracticalInfo::includes($page->slug);
    $practicalHub = $isPracticalGuide
        ? \App\Models\Page::query()->where('slug', \App\Support\PracticalInfo::HUB)->where('is_published', true)->first()
        : null;
    $otherGuides = $practicalHub
        ? \App\Support\PracticalInfo::pages()->reject(fn ($guide) => $guide->is($page))
        : collect();
@endphp

{{-- Hero --}}
<section class="relative isolate flex min-h-[45vh] items-end overflow-hidden bg-espresso-950">
    @if ($heroImage)
        <img src="{{ $heroImage }}" alt="{{ $heroAlt }}" class="absolute inset-0 h-full w-full object-cover">
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/70 to-espresso-950/40"></div>

    <div class="relative mx-auto w-full max-w-7xl px-4 pb-14 pt-24 sm:px-6 lg:px-8">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
            <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
            <span class="mx-2">/</span>
            @if ($practicalHub)
                <a href="{{ route('pages.show', $practicalHub->slug) }}" class="hover:text-white">{{ __('Practical Info') }}</a>
                <span class="mx-2">/</span>
            @endif
            <span class="text-safari-300">{{ $page->title }}</span>
        </nav>
        <p class="mt-6 text-xs font-semibold uppercase tracking-[0.18em] text-safari-300">{{ $meta['eyebrow'] }}</p>
        <h1 class="mt-3 max-w-3xl font-display text-4xl font-semibold leading-[1.05] text-white sm:text-5xl lg:text-6xl">{{ $page->title }}</h1>
        <div class="mt-5 h-px w-16 bg-safari-400"></div>
        @if ($meta['subtitle'])
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/85">{{ $meta['subtitle'] }}</p>
        @endif
        <div class="mt-6 flex flex-wrap gap-3 text-xs font-semibold uppercase tracking-[0.14em] text-white/80">
            @if ($document->isFaq())
                <span class="rounded-sm bg-white/10 px-4 py-2 ring-1 ring-white/15">{{ __(':count answers', ['count' => $questionCount]) }}</span>
                <span class="rounded-sm bg-white/10 px-4 py-2 ring-1 ring-white/15">{{ __(':count topics', ['count' => count($document->faqCategories)]) }}</span>
            @elseif ($document->sections)
                <span class="rounded-sm bg-white/10 px-4 py-2 ring-1 ring-white/15">{{ __(':count sections', ['count' => count($document->sections)]) }}</span>
            @endif
            @if ($meta['legal'] ?? false)
                <span class="rounded-sm bg-white/10 px-4 py-2 ring-1 ring-white/15">{{ __('Last updated :date', ['date' => $page->updated_at->translatedFormat('j F Y')]) }}</span>
            @endif
        </div>
    </div>
</section>

@php
    $helpCard = fn () => view('pages.partials.help-card');
@endphp

@if ($document->isFaq())
    {{-- FAQ: search, topic navigation and accordions --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20" x-data="{ q: '' }">
        <div class="grid gap-10 lg:grid-cols-12">
            <aside class="lg:col-span-4 xl:col-span-3">
                <div class="space-y-6 lg:sticky lg:top-28">
                    <div>
                        <label for="faq-search" class="sr-only">{{ __('Search the FAQs') }}</label>
                        <div class="relative">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-safari-500"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg>
                            <input id="faq-search" type="search" x-model.debounce.150ms="q" placeholder="{{ __('Search :count questions…', ['count' => $questionCount]) }}" class="w-full rounded-full border border-safari-200 bg-white py-3.5 pl-12 pr-4 text-[15px] text-ink-900 shadow-sm outline-none transition focus:border-safari-500 focus:ring-2 focus:ring-safari-200">
                        </div>
                    </div>

                    <nav aria-label="{{ __('FAQ topics') }}" class="hidden rounded-2xl bg-white p-3 ring-1 ring-safari-100 lg:block">
                        <p class="px-3 pb-2 pt-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-600">{{ __('Topics') }}</p>
                        @foreach ($document->faqCategories as $category)
                            <a href="#{{ $category['id'] }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 text-[15px] text-ink-800 transition hover:bg-safari-50 hover:text-safari-700">
                                {{ $category['title'] }}
                                <span class="rounded-sm bg-safari-50 px-2 py-0.5 text-xs font-semibold text-safari-700">{{ count($category['items']) }}</span>
                            </a>
                        @endforeach
                    </nav>

                    <div class="flex gap-2 overflow-x-auto pb-1 lg:hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        @foreach ($document->faqCategories as $category)
                            <a href="#{{ $category['id'] }}" class="flex-shrink-0 rounded-sm border border-safari-200 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-wide text-safari-700">{{ $category['title'] }}</a>
                        @endforeach
                    </div>

                    <div class="hidden lg:block">{!! $helpCard() !!}</div>
                </div>
            </aside>

            <div class="space-y-12 lg:col-span-8 xl:col-span-9">
                @if ($document->intro)
                    <div class="prose-content destination-prose">{!! $document->intro !!}</div>
                @endif

                @foreach ($document->faqCategories as $category)
                    <div id="{{ $category['id'] }}" class="scroll-mt-28" x-show="! q || $el.textContent.toLowerCase().includes(q.toLowerCase())">
                        <div class="flex items-baseline justify-between gap-4 border-b border-safari-100 pb-4">
                            <h2 class="font-display text-2xl font-semibold text-ink-900 sm:text-3xl">{{ $category['title'] }}</h2>
                            <span class="flex-shrink-0 text-xs font-semibold uppercase tracking-[0.14em] text-safari-600">{{ __(':count questions', ['count' => count($category['items'])]) }}</span>
                        </div>
                        <div class="mt-5 space-y-3">
                            @foreach ($category['items'] as $item)
                                <details class="group rounded-2xl bg-white px-6 py-5 shadow-sm ring-1 ring-safari-100 transition open:ring-safari-300" x-show="! q || $el.textContent.toLowerCase().includes(q.toLowerCase())">
                                    <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-display text-lg font-semibold text-ink-900 [&::-webkit-details-marker]:hidden">
                                        {{ $item['question'] }}
                                        <span class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-safari-50 text-lg text-safari-700 transition group-open:rotate-45">+</span>
                                    </summary>
                                    <div class="prose-content mt-4 text-[15px]">{!! $item['answer'] !!}</div>
                                </details>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <p x-show="q && ! [...$root.querySelectorAll('details')].some(el => el.textContent.toLowerCase().includes(q.toLowerCase()))" x-cloak class="rounded-2xl bg-white p-8 text-center text-ink-700 ring-1 ring-safari-100">
                    {{ __('No answers match “') }}<span x-text="q" class="font-semibold"></span>{{ __('”. Ask us directly and we’ll be happy to help.') }}
                </p>

                <div class="lg:hidden">{!! $helpCard() !!}</div>
            </div>
        </div>
    </section>
@else
    {{-- Document: contents list and section cards --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
        <div class="grid gap-10 lg:grid-cols-12">
            @if (count($document->sections) > 1)
                <aside class="lg:col-span-4 xl:col-span-3">
                    <div class="space-y-6 lg:sticky lg:top-28">
                        <details class="group rounded-2xl bg-white ring-1 ring-safari-100 lg:hidden">
                            <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-4 text-xs font-semibold uppercase tracking-[0.18em] text-safari-700 [&::-webkit-details-marker]:hidden">
                                {{ __('On this page') }}
                                <span class="text-lg transition group-open:rotate-45">+</span>
                            </summary>
                            <ol class="space-y-1 px-3 pb-4">
                                @foreach ($document->sections as $section)
                                    <li><a href="#{{ $section['id'] }}" class="block rounded-lg px-2 py-2 text-[15px] text-ink-800 hover:bg-safari-50">{{ $section['number'] ? $section['number'].'. ' : '' }}{{ $section['title'] }}</a></li>
                                @endforeach
                            </ol>
                        </details>

                        <nav aria-label="{{ __('On this page') }}" class="hidden rounded-2xl bg-white p-3 ring-1 ring-safari-100 lg:block">
                            <p class="px-3 pb-2 pt-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-600">{{ __('On this page') }}</p>
                            <ol>
                                @foreach ($document->sections as $section)
                                    <li>
                                        <a href="#{{ $section['id'] }}" class="flex gap-3 rounded-xl px-3 py-2 text-[14px] leading-snug text-ink-800 transition hover:bg-safari-50 hover:text-safari-700">
                                            <span class="w-5 flex-shrink-0 text-right font-semibold text-safari-500">{{ $section['number'] ?? $loop->iteration }}</span>
                                            {{ $section['title'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ol>
                        </nav>

                        <div class="hidden lg:block">{!! $helpCard() !!}</div>
                    </div>
                </aside>
            @endif

            <div class="{{ count($document->sections) > 1 ? 'lg:col-span-8 xl:col-span-9' : 'lg:col-span-8 lg:col-start-3' }} space-y-6">
                @if (trim(strip_tags($document->intro)) !== '')
                    <div class="prose-content destination-prose rounded-2xl bg-safari-100/50 p-6 sm:p-8">{!! $document->intro !!}</div>
                @endif

                @foreach ($document->sections as $section)
                    <article id="{{ $section['id'] }}" class="scroll-mt-28 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-safari-100 sm:p-8">
                        <h2 class="flex items-start gap-4 font-display text-2xl font-semibold text-ink-900">
                            <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-safari-600 font-sans text-sm font-semibold text-white">{{ $section['number'] ?? $loop->iteration }}</span>
                            <span class="pt-1">{{ $section['title'] }}</span>
                        </h2>
                        @if (trim(strip_tags($section['html'])) !== '')
                            <div class="prose-content mt-5 sm:pl-14">{!! $section['html'] !!}</div>
                        @endif
                    </article>
                @endforeach

                <div class="lg:hidden">{!! $helpCard() !!}</div>
            </div>
        </div>
    </section>
@endif

@if ($otherGuides->isNotEmpty())
    <section class="border-t border-safari-100 bg-safari-50 py-14 lg:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div data-seo-ignore>
                    <p class="label-caps text-safari-600">{{ __('Practical Info') }}</p>
                    <h2 class="mt-2 font-display text-2xl font-semibold text-ink-900 sm:text-3xl">{{ __('More to Know Before You Travel') }}</h2>
                </div>
                <a href="{{ route('pages.show', $practicalHub->slug) }}" class="text-xs font-semibold uppercase tracking-[0.14em] text-safari-700 hover:text-safari-800">{{ __('All practical info') }} <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($otherGuides as $guide)
                    <a href="{{ route('pages.show', $guide->slug) }}" data-seo-card class="group flex items-center gap-4 rounded-sm bg-white p-4 ring-1 ring-safari-100 transition hover:ring-safari-300">
                        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-sm bg-safari-50 text-safari-700 transition group-hover:bg-safari-600 group-hover:text-white">
                            <x-feature-icon :name="\App\Support\PracticalInfo::topics()[$guide->slug]['icon']" class="h-5 w-5" />
                        </span>
                        <span class="text-[15px] font-semibold text-ink-900">{{ $guide->title }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif

<x-cta-banner :title="__('Ready to Plan Your Safari?')">
    {{ __('Our Tanzania-based team will design a private itinerary around your dates, interests and budget.') }}
</x-cta-banner>

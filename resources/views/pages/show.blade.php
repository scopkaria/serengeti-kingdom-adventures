@php
    $heroMedia = $page->getFirstMedia('featured_image');
    $heroImage = $heroMedia?->getUrl('hero') ?: $fallbackHeroImage;
    $heroAlt = $heroMedia ? \App\Support\Seo::altText($heroMedia, $page->title) : ($fallbackHeroAlt ?? $page->title);
    $teamMembers = $page->slug === 'about-us'
        ? \App\Models\TeamMember::where('is_published', true)->orderBy('sort_order')->get()
        : collect();

    $jsonLd = collect([
        \App\Support\Seo::breadcrumbs([
            ['name' => __('Home'), 'url' => route('home')],
            ['name' => $page->title, 'url' => $page->seoCanonicalUrl()],
        ]),
        $document?->isFaq() ? \App\Support\Seo::faqPage(array_map(fn (array $faq) => [
            'question' => $faq['question'],
            'answer' => trim(strip_tags($faq['answer'])),
        ], $document->allQuestions())) : null,
    ])->filter()->map(fn (array $data) => view('components.json-ld', ['data' => $data])->render())->implode("
");
@endphp

<x-layout
    :title="$page->seoTitle()"
    :description="$page->seoDescription()"
    :canonical="$page->seoCanonicalUrl()"
    :noindex="$page->noindex"
    :image="$heroMedia?->getUrl('card')"
    :jsonLd="$jsonLd"
>
    @if ($isBespoke)
        @include("pages.bespoke.{$page->slug}")
    @elseif ($page->slug === 'about-us')
        <section class="relative isolate flex min-h-[45vh] items-end overflow-hidden bg-espresso-950">
            @if ($heroImage)
                <img src="{{ $heroImage }}" alt="{{ $heroAlt }}" class="absolute inset-0 h-full w-full object-cover">
            @endif
            <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/30 to-espresso-950/10"></div>
            <div class="relative mx-auto max-w-5xl px-4 pb-14 pt-28 text-center sm:px-6 lg:px-8">
                <h1 class="font-display text-4xl font-semibold text-white sm:text-5xl">{{ $page->title }}</h1>
            </div>
        </section>
    @else
        @include('pages.partials.document')
    @endif

    @if ($page->slug === 'about-us')
        <section class="border-b border-safari-100 bg-safari-50 py-14">
            <div class="mx-auto grid max-w-5xl grid-cols-2 gap-6 px-4 sm:px-6 md:grid-cols-4 lg:px-8">
                @foreach ([
                    ['icon' => 'calendar', 'value' => '100%', 'label' => __('Private & Tailor-Made Trips')],
                    ['icon' => 'map', 'value' => '24h', 'label' => __('Reply to Every Enquiry')],
                    ['icon' => 'user-group', 'value' => __('Local'), 'label' => __('Tanzanian Guides & Team')],
                    ['icon' => 'book-open', 'value' => '1:1', 'label' => __('One Safari Expert, Start to Finish')],
                ] as $stat)
                    <div class="rounded-2xl bg-white p-6 text-center shadow-sm ring-1 ring-safari-100">
                        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-safari-100 text-safari-700">
                            <x-feature-icon :name="$stat['icon']" class="h-5 w-5" />
                        </div>
                        <p class="mt-3 font-display text-2xl font-semibold text-ink-900 sm:text-3xl">{{ $stat['value'] }}</p>
                        <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-safari-700">{{ $stat['label'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- A bespoke about page uses only the body's lead (pages.partials.bespoke-lead). --}}
    @if ($page->slug === 'about-us' && ! $isBespoke)
        <section class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="prose-content">
                {!! $page->body !!}
            </div>
        </section>
    @endif

    @if ($teamMembers->isNotEmpty())
        <section
            id="team"
            class="bg-white py-20"
            x-data="{
                modalOpen: false,
                activeIndex: 0,
                members: {{ \Illuminate\Support\Js::from($teamMembers->map(fn ($member) => [
                    'name' => $member->name,
                    'role' => $member->role,
                    'bio' => $member->bio,
                    'phone' => ($contact = \App\Support\ContactNumbers::forTeamMember($member))['number'] ?? null,
                    'tel' => $contact['tel'] ?? null,
                    'flag' => $contact['flag'] ?? null,
                    'whatsapp' => $contact['whatsapp'] ?? null,
                    'email' => $member->email,
                    'photo' => $member->getFirstMediaUrl('photo', 'hero'),
                ])) }},
                openModal(i) { this.activeIndex = i; this.modalOpen = true },
            }"
        >
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <p class="eyebrow">{{ __('Familiar Faces on Safari') }}</p>
                <h2 class="mt-2 font-display text-3xl font-semibold text-ink-900">{{ __('Our Leadership') }}</h2>
                <p class="mt-3 max-w-2xl text-ink-700">
                    {{ __('A Tanzanian family legacy behind every itinerary. Tap a face to read their full story.') }}
                </p>

                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($teamMembers as $member)
                        @php $photo = $member->getFirstMediaUrl('photo', 'card'); @endphp
                        <button
                            type="button"
                            @click="openModal({{ $loop->index }})"
                            class="group rounded-2xl bg-safari-50 p-8 text-center shadow-sm ring-1 ring-safari-100 transition hover:shadow-lg"
                        >
                            @if ($photo)
                                <img src="{{ $photo }}" alt="{{ $member->name }}" class="mx-auto h-28 w-28 rounded-full object-cover ring-4 ring-white transition group-hover:ring-safari-200">
                            @endif
                            <p class="mt-5 font-display text-xl font-semibold text-ink-900">{{ $member->name }}</p>
                            @if ($member->role)
                                <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-safari-600">{{ $member->role }}</p>
                            @endif
                            @if ($member->bio)
                                <p class="mx-auto mt-3 line-clamp-3 text-sm leading-relaxed text-ink-700">{{ $member->bio }}</p>
                            @endif
                            <span class="mt-4 inline-block text-xs font-semibold uppercase tracking-wide text-safari-600 group-hover:text-safari-700">{{ __('View Profile →') }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div
                x-show="modalOpen"
                x-cloak
                @keydown.escape.window="modalOpen = false"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <div @click="modalOpen = false" x-show="modalOpen" x-transition.opacity class="absolute inset-0 bg-black/75"></div>

                <div x-show="modalOpen" x-transition class="relative grid w-full max-w-3xl grid-cols-1 overflow-hidden rounded-2xl bg-white shadow-2xl sm:grid-cols-2">
                    <button
                        type="button"
                        @click="modalOpen = false"
                        aria-label="{{ __('Close') }}"
                        class="absolute right-4 top-4 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-ink-900 shadow-sm transition hover:bg-white"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>

                    <div class="aspect-[4/3] sm:aspect-auto">
                        <img :src="members[activeIndex]?.photo" :alt="members[activeIndex]?.name" class="h-full w-full object-cover">
                    </div>

                    <div class="flex flex-col justify-center p-8">
                        <p class="font-display text-2xl font-semibold text-ink-900" x-text="members[activeIndex]?.name"></p>
                        <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-safari-600" x-text="members[activeIndex]?.role"></p>
                        <p class="mt-4 text-sm leading-relaxed text-ink-700" x-text="members[activeIndex]?.bio"></p>
                        <div class="mt-6 space-y-3 border-t border-safari-100 pt-5" x-show="members[activeIndex]?.phone || members[activeIndex]?.email">
                            <a :href="members[activeIndex]?.tel" x-show="members[activeIndex]?.phone" class="flex items-center gap-3 font-semibold text-ink-900 hover:text-safari-700">
                                <span x-show="members[activeIndex]?.flag === 'us'" class="flex"><x-flag code="us" /></span>
                                <span x-show="members[activeIndex]?.flag === 'tz'" class="flex"><x-flag code="tz" /></span>
                                <svg x-show="! members[activeIndex]?.flag" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 text-safari-600"><path fill-rule="evenodd" d="M2 3.5A1.5 1.5 0 013.5 2h1.148a1.5 1.5 0 011.465 1.175l.513 2.31a1.5 1.5 0 01-1.024 1.743l-1.33.443a11.026 11.026 0 006.064 6.064l.443-1.33a1.5 1.5 0 011.743-1.024l2.31.513A1.5 1.5 0 0118 13.352V14.5a1.5 1.5 0 01-1.5 1.5H15C8.096 16 2.5 10.404 2.5 3.5V3.5z" clip-rule="evenodd" /></svg>
                                <span x-text="members[activeIndex]?.phone"></span>
                            </a>
                            <a :href="`mailto:${members[activeIndex]?.email}`" x-show="members[activeIndex]?.email" class="flex items-center gap-3 text-sm text-safari-600 hover:text-safari-700">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4"><path d="M3 4a2 2 0 00-2 2v1.161l8.441 4.221a1.25 1.25 0 001.118 0L19 7.162V6a2 2 0 00-2-2H3z" /><path d="M19 8.839l-7.77 3.885a2.75 2.75 0 01-2.46 0L1 8.839V14a2 2 0 002 2h14a2 2 0 002-2V8.839z" /></svg>
                                <span x-text="members[activeIndex]?.email" class="break-all"></span>
                            </a>
                            <a :href="members[activeIndex]?.whatsapp" x-show="members[activeIndex]?.whatsapp" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-sm bg-[#25D366] px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-white hover:bg-[#1ebe5a]">
                                {{ __('Call or WhatsApp') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <x-cta-banner :title="__('Let\'s Plan Your Journey')">
            {{ __('Speak directly with our team about tailoring a safari, trek, or Zanzibar escape around you.') }}
        </x-cta-banner>
    @endif
</x-layout>

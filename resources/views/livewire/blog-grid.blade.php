<div x-data="{ filtersOpen: false }" class="grid gap-12 lg:grid-cols-12">
    {{-- Filters --}}
    <aside class="lg:col-span-3">
        <button type="button" @click="filtersOpen = ! filtersOpen" class="flex w-full items-center justify-between border-y border-safari-200 py-4 lg:hidden" :aria-expanded="filtersOpen">
            <span class="journal-kicker text-ink-900">{{ __('Filters') }}</span>
            <span class="text-safari-700" x-text="filtersOpen ? '−' : '+'"></span>
        </button>

        <div :class="filtersOpen ? 'block' : 'hidden lg:block'" class="space-y-10 pt-8 lg:sticky lg:top-32 lg:pt-0">
            <div>
                <label for="journal-search" class="journal-kicker text-safari-700">{{ __('Search articles') }}</label>
                <div class="relative mt-4">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="pointer-events-none absolute left-0 top-1/2 h-4 w-4 -translate-y-1/2 text-safari-500" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg>
                    <input id="journal-search" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Migration, Kilimanjaro, Zanzibar…') }}" class="w-full border-0 border-b border-safari-300 bg-transparent py-2.5 pl-7 pr-2 text-[15px] text-ink-900 outline-none placeholder:text-ink-400 focus:border-safari-600 focus:ring-0">
                </div>
            </div>

            <div>
                <p class="journal-kicker text-safari-700">{{ __('Topics') }}</p>
                <ul class="mt-4 space-y-1">
                    <li>
                        <button type="button" wire:click="$set('topic', '')" @class(['journal-filter', 'is-active' => $topic === ''])>
                            <span>{{ __('All topics') }}</span>
                        </button>
                    </li>
                    @foreach ($topics as $option)
                        <li>
                            <button type="button" wire:click="$set('topic', '{{ $option['key'] }}')" @class(['journal-filter', 'is-active' => $topic === $option['key']]) @if ($topic === $option['key']) aria-current="true" @endif>
                                <span>{{ $option['label'] }}</span>
                                <span class="journal-filter__count">{{ $option['count'] }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <fieldset>
                <legend class="journal-kicker text-safari-700">{{ __('Reading time') }}</legend>
                <div class="mt-4 space-y-1">
                    @foreach ($lengths as $value => $label)
                        <label @class(['journal-filter cursor-pointer', 'is-active' => $length === $value])>
                            <span>{{ $label }}</span>
                            <input type="radio" wire:model.live="length" value="{{ $value }}" class="sr-only">
                        </label>
                    @endforeach
                    @if ($length !== '')
                        <button type="button" wire:click="$set('length', '')" class="mt-2 text-xs font-semibold uppercase tracking-[0.12em] text-safari-700 hover:text-safari-800">{{ __('Any length') }}</button>
                    @endif
                </div>
            </fieldset>

            <div>
                <label for="journal-sort" class="journal-kicker text-safari-700">{{ __('Sort by') }}</label>
                <select id="journal-sort" wire:model.live="sort" class="mt-4 w-full rounded-sm border border-safari-200 bg-white px-3 py-2.5 text-[15px] text-ink-900 outline-none focus:border-safari-500 focus:ring-2 focus:ring-safari-200">
                    @foreach ($sorts as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bg-espresso-950 p-6 text-white" data-seo-ignore>
                <p class="journal-kicker text-safari-300">{{ __('Ask a Local Expert') }}</p>
                <p class="mt-3 font-display text-xl font-light italic leading-snug">{{ __('Have a question about your trip?') }}</p>
                <p class="mt-2 text-sm leading-relaxed text-white/70">{{ __('Our team in Arusha answers personally.') }}</p>
                <a href="{{ route('plan-safari') }}" class="btn-solid mt-5 w-full">{{ __('Ask Our Team') }}</a>
            </div>
        </div>
    </aside>

    {{-- Stories --}}
    <div class="lg:col-span-9">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-safari-200 pb-5">
            <p class="font-display text-2xl font-light italic text-ink-900" wire:loading.class="opacity-50">
                {{ trans_choice('{0} No stories found|{1} :count story|[2,*] :count stories', $total, ['count' => $total]) }}
            </p>
            @if ($this->isFiltered())
                <button type="button" wire:click="clearFilters" class="journal-link">{{ __('Clear filters') }}</button>
            @endif
        </div>

        <div wire:loading.class="opacity-60" class="transition-opacity">
            @if ($featured)
                <a href="{{ route('blog.show', $featured->slug) }}" class="group mt-10 grid overflow-hidden bg-white shadow-[0_30px_60px_-30px_rgb(20_17_15/0.35)] md:grid-cols-2" wire:key="featured-{{ $featured->id }}">
                    @php $featuredMedia = $featured->getFirstMedia('featured_image'); @endphp
                    <div class="relative aspect-[4/3] overflow-hidden md:aspect-auto md:min-h-[24rem]">
                        @if ($featuredMedia)
                            <img src="{{ $featuredMedia->getUrl('hero') }}" alt="{{ \App\Support\Seo::altText($featuredMedia, $featured->title) }}" class="absolute inset-0 h-full w-full object-cover transition duration-1000 ease-out group-hover:scale-[1.03]">
                        @endif
                        <span class="absolute left-5 top-5 bg-white/95 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-safari-700">{{ __('Latest') }}@if ($featured->topicLabel()) · {{ $featured->topicLabel() }}@endif</span>
                    </div>
                    <div class="flex flex-col justify-center p-8 sm:p-10">
                        <p class="journal-meta">
                            @if ($featured->published_at)<time datetime="{{ $featured->published_at->toDateString() }}">{{ $featured->published_at->translatedFormat('j F Y') }}</time><span aria-hidden="true">·</span>@endif
                            <span>{{ __(':minutes min read', ['minutes' => $featured->readingMinutes()]) }}</span>
                        </p>
                        <h2 class="mt-4 font-display text-3xl font-light leading-[1.12] text-ink-900 transition group-hover:text-safari-700">{{ $featured->title }}</h2>
                        <div class="mt-5 h-px w-14 bg-safari-400"></div>
                        @if ($standfirst = $featured->standfirst(240))
                            <p class="mt-5 text-[15px] leading-relaxed text-ink-600">{{ $standfirst }}</p>
                        @endif
                        <span class="journal-link mt-7">{{ __('Read the story') }}</span>
                    </div>
                </a>
            @endif

            @if ($posts->isNotEmpty())
                <div class="mt-12 grid grid-cols-1 gap-x-10 gap-y-14 sm:grid-cols-2">
                    @foreach ($posts as $post)
                        <x-blog-card :post="$post" wire:key="post-{{ $post->id }}" />
                    @endforeach
                </div>
            @elseif (! $featured)
                <div class="mt-12 bg-white p-10 text-center ring-1 ring-safari-100">
                    <p class="font-display text-2xl font-light italic text-ink-900">{{ __('No stories match these filters yet.') }}</p>
                    <p class="mt-3 text-[15px] text-ink-600">{{ __('Try another topic, or ask our team directly: we are happy to help.') }}</p>
                    <button type="button" wire:click="clearFilters" class="btn-outline mt-6">{{ __('Show all stories') }}</button>
                </div>
            @endif
        </div>

        @if ($hasMore)
            <div class="mt-16 flex justify-center">
                <button type="button" wire:click="loadMore" wire:loading.attr="disabled" class="btn-outline min-w-[14rem] disabled:cursor-wait disabled:opacity-70">
                    <span wire:loading.remove wire:target="loadMore">{{ __('Load More Stories') }}</span>
                    <span wire:loading wire:target="loadMore">{{ __('Loading…') }}</span>
                </button>
            </div>
        @endif
    </div>
</div>

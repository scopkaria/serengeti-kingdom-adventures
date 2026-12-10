@php
    // Shortcuts shown before anything is typed.
    $popular = [__('Serengeti'), __('Kilimanjaro'), __('Zanzibar'), __('Ngorongoro'), __('Packing list'), __('Balloon')];
@endphp

{{-- Site search, opened from the magnifying glass in the menu (or "/"). Suggestions appear from the third letter. --}}
<div
    x-data="{
        open: false,
        query: '',
        results: [],
        loading: false,
        searched: '',
        active: -1,
        allUrl: @js(route('search')),
        timer: null,
        controller: null,
        show() { this.open = true; this.$nextTick(() => this.$refs.input.focus()); },
        close() { this.open = false; this.active = -1; },
        search() {
            clearTimeout(this.timer);
            const query = this.query.trim();
            if (query.length < {{ \App\Support\SiteSearch::MIN_LENGTH }}) { this.results = []; this.searched = ''; this.loading = false; return; }
            this.loading = true;
            this.timer = setTimeout(async () => {
                this.controller?.abort();
                this.controller = new AbortController();
                try {
                    const response = await fetch(@js(route('search.suggest')) + '?q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' }, signal: this.controller.signal });
                    const data = await response.json();
                    if (data.query !== this.query.trim()) { return; }
                    this.results = data.results;
                    this.allUrl = data.all_url;
                    this.searched = data.query;
                    this.active = -1;
                    this.loading = false;
                } catch (error) {
                    if (error.name !== 'AbortError') { this.loading = false; }
                }
            }, 180);
        },
        move(step) { if (this.results.length) { this.active = (this.active + step + this.results.length) % this.results.length; } },
        go() {
            if (this.active >= 0) { window.location = this.results[this.active].url; return; }
            if (this.query.trim().length >= {{ \App\Support\SiteSearch::MIN_LENGTH }}) { window.location = @js(route('search')) + '?q=' + encodeURIComponent(this.query.trim()); }
        },
        parts(text) {
            const index = this.searched ? text.toLowerCase().indexOf(this.searched.toLowerCase()) : -1;
            return index < 0 ? [text, '', ''] : [text.slice(0, index), text.slice(index, index + this.searched.length), text.slice(index + this.searched.length)];
        },
    }"
    @open-search.window="show()"
    @keydown.window="if ($event.key === '/' && !open && !['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) && !$event.target.isContentEditable) { $event.preventDefault(); show(); }"
    @keydown.escape.window="close()"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
>
    <div x-show="open" x-cloak class="fixed inset-0 z-[60]" role="dialog" aria-modal="true" aria-label="{{ __('Search the website') }}" data-site-search>
        <div x-show="open" x-transition.opacity class="absolute inset-0 bg-espresso-950/60 backdrop-blur-sm" @click="close()"></div>

        <div
            x-show="open"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="opacity-0 -translate-y-3"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="relative mx-auto flex max-h-[100svh] w-full max-w-2xl flex-col bg-white shadow-2xl sm:mt-[8vh] sm:max-h-[80vh] sm:rounded-2xl"
        >
            <form action="{{ route('search') }}" method="GET" role="search" class="flex items-center gap-3 border-b border-safari-100 px-4 py-3 sm:px-6" @submit.prevent="go()">
                <x-feature-icon name="magnifying-glass" class="h-6 w-6 shrink-0 text-safari-600" />
                <label for="site-search-input" class="sr-only">{{ __('Search the website') }}</label>
                <input
                    id="site-search-input"
                    x-ref="input"
                    x-model="query"
                    @input="search()"
                    @keydown.arrow-down.prevent="move(1)"
                    @keydown.arrow-up.prevent="move(-1)"
                    type="search"
                    name="q"
                    autocomplete="off"
                    spellcheck="false"
                    maxlength="100"
                    placeholder="{{ __('Search safaris, climbs, parks, lodges…') }}"
                    class="min-w-0 flex-1 border-0 bg-transparent py-3 font-display text-xl text-ink-900 placeholder:text-ink-500 focus:outline-none focus:ring-0 sm:text-2xl"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="site-search-results"
                    :aria-expanded="(results.length > 0).toString()"
                    :aria-activedescendant="active >= 0 ? 'site-search-result-' + active : null"
                >
                <span x-show="loading" x-cloak class="h-5 w-5 shrink-0 animate-spin rounded-full border-2 border-safari-200 border-t-safari-600" aria-hidden="true"></span>
                <button type="button" @click="close()" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-safari-50 text-ink-900 transition hover:bg-safari-100" aria-label="{{ __('Close search') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </form>

            <div class="overflow-y-auto px-2 py-3 sm:px-4">
                {{-- Before typing: popular searches --}}
                <div x-show="query.trim().length < {{ \App\Support\SiteSearch::MIN_LENGTH }}" class="px-2 py-2">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-600">{{ __('Popular searches') }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($popular as $term)
                            <button type="button" @click="query = @js($term); search(); $refs.input.focus()" class="rounded-full border border-safari-200 px-4 py-1.5 text-sm text-ink-800 transition hover:border-safari-500 hover:bg-safari-50">{{ $term }}</button>
                        @endforeach
                    </div>
                    <p class="mt-4 text-xs text-ink-500">{{ __('Type at least 3 letters to see suggestions.') }}</p>
                </div>

                {{-- Suggestions --}}
                <ul id="site-search-results" role="listbox" x-show="results.length" x-cloak class="space-y-0.5">
                    <template x-for="(result, index) in results" :key="result.url">
                        <li role="option" :id="'site-search-result-' + index" :aria-selected="(active === index).toString()">
                            <a :href="result.url" @mouseenter="active = index" class="flex items-center gap-4 rounded-xl px-3 py-2.5 transition" :class="active === index ? 'bg-safari-50' : ''">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-safari-100 text-safari-600">
                                    <template x-if="result.image"><img :src="result.image" alt="" class="h-full w-full object-cover" loading="lazy"></template>
                                    <template x-if="!result.image"><x-feature-icon name="document-text" class="h-5 w-5" /></template>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[15px] font-medium text-ink-900"><span x-text="parts(result.title)[0]"></span><mark class="rounded-sm bg-safari-100 text-ink-900" x-text="parts(result.title)[1]"></mark><span x-text="parts(result.title)[2]"></span></span>
                                    <span class="block truncate text-xs text-ink-500" x-text="result.meta" x-show="result.meta"></span>
                                    <template x-if="result.snippet"><span class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-ink-700"><span x-text="result.snippet.before"></span><mark class="rounded-sm bg-safari-100 text-ink-900" x-text="result.snippet.match"></mark><span x-text="result.snippet.after"></span></span></template>
                                </span>
                                <span class="hidden shrink-0 rounded-full bg-safari-50 px-2.5 py-1 text-[11px] font-semibold text-safari-700 sm:inline" x-text="result.type"></span>
                            </a>
                        </li>
                    </template>
                </ul>

                {{-- Nothing found --}}
                <div x-show="!loading && searched && !results.length" x-cloak class="px-3 py-8 text-center">
                    <p class="font-display text-xl text-ink-900">{{ __('Nothing found for') }} “<span x-text="searched"></span>”</p>
                    <p class="mt-2 text-sm text-ink-600">{{ __('Try another word, or tell us what you are looking for and we will plan it for you.') }}</p>
                    <a href="{{ route('plan-safari') }}" class="btn-solid mt-5">{{ __('Plan Your Safari') }}</a>
                </div>
            </div>

            <a x-show="results.length" x-cloak :href="allUrl" class="flex items-center justify-between border-t border-safari-100 px-5 py-4 text-sm font-semibold text-safari-700 transition hover:bg-safari-50 sm:rounded-b-2xl sm:px-7">
                <span>{{ __('See all results for') }} “<span x-text="searched"></span>”</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>
</div>

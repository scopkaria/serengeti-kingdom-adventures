@php
    $total = $results->flatten(1)->count();
    $tooShort = mb_strlen($query) < \App\Support\SiteSearch::MIN_LENGTH;
@endphp

<x-layout :title="($query !== '' ? __('Search results for “:query”', ['query' => $query]) : __('Search')).' | '.config('app.name')" :noindex="true">
    <section class="bg-espresso-950 py-16 text-white lg:py-20">
        <div class="mx-auto max-w-4xl px-6 sm:px-8">
            <p class="label-caps text-safari-300">{{ __('Search') }}</p>
            <h1 class="heading-lg mt-4">{{ __('Search the website') }}</h1>
            <form action="{{ route('search') }}" method="GET" role="search" class="mt-8 flex gap-3">
                <label for="search-page-input" class="sr-only">{{ __('Search the website') }}</label>
                <input id="search-page-input" type="search" name="q" value="{{ $query }}" minlength="{{ \App\Support\SiteSearch::MIN_LENGTH }}" maxlength="100" placeholder="{{ __('Search safaris, climbs, parks, lodges…') }}" class="min-w-0 flex-1 rounded-sm border border-white/15 bg-white/5 px-5 py-4 text-lg text-white placeholder:text-safari-300/70 focus:border-safari-400 focus:outline-none focus:ring-1 focus:ring-safari-400">
                <button type="submit" class="btn-solid px-6">
                    <x-feature-icon name="magnifying-glass" class="h-5 w-5" />
                    <span class="hidden sm:inline">{{ __('Search') }}</span>
                </button>
            </form>
            @if (! $tooShort)
                <p class="mt-5 text-sm text-white/70">{{ trans_choice(':count result for “:query”|:count results for “:query”', $total, ['count' => $total, 'query' => $query]) }}</p>
            @endif
        </div>
    </section>

    <section class="py-14 lg:py-20">
        <div class="mx-auto max-w-4xl px-6 sm:px-8">
            @if ($tooShort)
                <p class="text-ink-700">{{ __('Type at least 3 letters to search.') }}</p>
            @elseif ($total === 0)
                <div class="rounded-2xl bg-safari-50 p-8 text-center">
                    <p class="font-display text-2xl text-ink-900">{{ __('Nothing found for') }} “{{ $query }}”</p>
                    <p class="mt-3 text-ink-700">{{ __('Try another word, or tell us what you are looking for and we will plan it for you.') }}</p>
                    <a href="{{ route('plan-safari') }}" class="btn-solid mt-6">{{ __('Plan Your Safari') }}</a>
                </div>
            @else
                <div class="space-y-12">
                    @foreach ($results as $type => $items)
                        <div>
                            <h2 class="border-b border-safari-100 pb-3 text-[11px] font-semibold uppercase tracking-[0.2em] text-safari-600">{{ $type }} <span class="text-ink-500">({{ $items->count() }})</span></h2>
                            <ul class="mt-2 divide-y divide-safari-100">
                                @foreach ($items as $result)
                                    <li>
                                        <a href="{{ $result['url'] }}" class="group flex items-center gap-5 py-4">
                                            <span class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-safari-100 text-safari-600 sm:h-20 sm:w-28">
                                                @if ($result['image'])
                                                    <img src="{{ $result['image'] }}" alt="" class="h-full w-full object-cover" loading="lazy">
                                                @else
                                                    <x-feature-icon name="document-text" class="h-6 w-6" />
                                                @endif
                                            </span>
                                            <span class="min-w-0">
                                                <span class="block font-display text-lg leading-snug text-ink-900 group-hover:text-safari-700">{{ $result['title'] }}</span>
                                                @if ($result['meta'])
                                                    <span class="mt-1 block text-sm text-ink-500">{{ $result['meta'] }}</span>
                                                @endif
                                                @if ($result['snippet'])
                                                    <span class="mt-1 block text-sm leading-relaxed text-ink-700">{{ $result['snippet']['before'] }}<mark class="rounded-sm bg-safari-100 text-ink-900">{{ $result['snippet']['match'] }}</mark>{{ $result['snippet']['after'] }}</span>
                                                @endif
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layout>

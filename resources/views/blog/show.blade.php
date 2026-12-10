@php
    $heroMedia = $post->getFirstMedia('featured_image');
    $heroImage = $heroMedia?->getUrl('hero');
    $heroAlt = \App\Support\Seo::altText($heroMedia, $post->title);
    $url = $post->seoCanonicalUrl();
    $headings = $article['headings'];

    $share = [
        'WhatsApp' => 'https://wa.me/?text='.rawurlencode($post->title.' '.$url),
        'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url),
        'X' => 'https://twitter.com/intent/tweet?url='.rawurlencode($url).'&text='.rawurlencode($post->title),
        'Email' => 'mailto:?subject='.rawurlencode($post->title).'&body='.rawurlencode($url),
    ];
@endphp

<x-layout
    :title="$post->seoTitle()"
    :description="$post->seoDescription()"
    :canonical="$url"
    :noindex="$post->noindex"
    :image="$heroMedia?->getUrl('card')"
    type="article"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::article($post)]) . view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => __('Home'), 'url' => route('home')],
        ['name' => __('Blog'), 'url' => route('blog.index')],
        ['name' => $post->title, 'url' => $url],
    ])]) . (($faqPage = \App\Support\Seo::faqPage($post->faqs())) ? view('components.json-ld', ['data' => $faqPage]) : '')"
>
    {{-- Reading progress --}}
    <div
        x-data="{ progress: 0 }"
        x-init="const update = () => { const end = document.getElementById('article-end'); const top = document.getElementById('article-start')?.getBoundingClientRect().top + window.scrollY; const bottom = end ? end.getBoundingClientRect().top + window.scrollY - window.innerHeight : document.body.scrollHeight; progress = Math.min(100, Math.max(0, (window.scrollY - top) / Math.max(1, bottom - top) * 100)); }; update(); window.addEventListener('scroll', update, { passive: true }); window.addEventListener('resize', update);"
        class="pointer-events-none fixed inset-x-0 top-0 z-[60] h-[3px]"
        aria-hidden="true"
    >
        <span x-ref="anchor" class="block h-full bg-gradient-to-r from-safari-400 to-[#d6ac55] transition-[width] duration-150" :style="`width: ${progress}%`"></span>
    </div>

    {{-- Opening --}}
    <header class="relative isolate flex min-h-[78vh] items-end overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="{{ $heroAlt }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/55 to-espresso-950/15"></div>

        <div class="relative mx-auto w-full max-w-4xl px-4 pb-16 pt-32 text-center sm:px-6 lg:pb-20">
            <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/55">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                <span class="mx-2">/</span>
                <a href="{{ route('blog.index') }}" class="hover:text-white">{{ __('Blog') }}</a>
            </nav>
            @if ($post->topicLabel())
                <a href="{{ route('blog.index', ['topic' => $post->topic]) }}" class="mt-8 inline-block border border-white/30 px-4 py-1.5 text-[10px] font-semibold uppercase tracking-[0.22em] text-safari-300 transition hover:border-safari-300 hover:text-white">{{ $post->topicLabel() }}</a>
            @endif
            <p class="journal-meta mt-6 justify-center text-white/70">
                @if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time><span aria-hidden="true">·</span>@endif
                <span>{{ __(':minutes min read', ['minutes' => $post->readingMinutes()]) }}</span>
            </p>
            <h1 class="mt-6 font-display text-4xl font-light leading-[1.06] text-white sm:text-5xl lg:text-[4.25rem]">{{ $post->title }}</h1>
            <div class="mx-auto mt-8 h-px w-16 bg-safari-400"></div>
            <p class="mt-6 text-[11px] font-semibold uppercase tracking-[0.22em] text-white/65">{{ __('Words by :author', ['author' => $post->author_name ?: __('Serengeti Kingdom Adventures')]) }}</p>
            <div class="mt-6 flex flex-wrap justify-center gap-2">
                @foreach ($share as $network => $shareUrl)
                    <a href="{{ $shareUrl }}" target="_blank" rel="noopener" class="border border-white/25 px-3 py-1.5 text-[11px] font-semibold text-white/80 transition hover:border-white hover:text-white" aria-label="{{ __('Share on :network', ['network' => $network]) }}">{{ $network }}</a>
                @endforeach
            </div>
        </div>
    </header>

    <div id="article-start" class="bg-[#fbf8f3]">
        {{-- Standfirst --}}
        @if ($post->excerpt && ($standfirst = $post->standfirst(320)) && ! str_contains(strip_tags($article['html']), \Illuminate\Support\Str::before($standfirst, '...')))
            <div class="mx-auto max-w-3xl px-4 pt-16 text-center sm:px-6 lg:pt-20">
                <p class="font-display text-2xl font-light italic leading-relaxed text-ink-800 sm:text-[1.75rem]">{{ $standfirst }}</p>
            </div>
        @endif

        <div class="mx-auto grid max-w-6xl gap-12 px-4 pb-20 pt-14 sm:px-6 lg:grid-cols-12 lg:px-8 lg:pt-16">
            {{-- Contents and sharing --}}
            <aside class="order-2 lg:order-1 lg:col-span-3">
                <div class="space-y-10 lg:sticky lg:top-32">
                    @if (count($headings) > 1)
                        <nav aria-label="{{ __('In this story') }}" class="hidden lg:block">
                            <p class="journal-kicker text-safari-700">{{ trans_choice('{1} In this article · :count section|[2,*] In this article · :count sections', count($headings), ['count' => count($headings)]) }}</p>
                            <ol class="mt-5 space-y-3 border-l border-safari-200">
                                @foreach ($headings as $heading)
                                    <li><a href="#{{ $heading['id'] }}" class="-ml-px flex gap-3 border-l border-transparent pl-4 text-[14px] leading-snug text-ink-600 transition hover:border-safari-600 hover:text-ink-900"><span class="font-display font-semibold text-safari-500">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span>{{ $heading['title'] }}</span></a></li>
                                @endforeach
                            </ol>
                        </nav>
                    @endif

                    <div x-data="{ copied: false }">
                        <p class="journal-kicker text-safari-700">{{ __('Share this story') }}</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($share as $network => $shareUrl)
                                <a href="{{ $shareUrl }}" target="_blank" rel="noopener" class="journal-share">{{ $network }}</a>
                            @endforeach
                            <button type="button" class="journal-share" @click="navigator.clipboard.writeText(@js($url)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                                <span x-show="! copied">{{ __('Copy link') }}</span>
                                <span x-show="copied" x-cloak>{{ __('Copied!') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- Story --}}
            <article class="order-1 min-w-0 lg:order-2 lg:col-span-9 xl:col-span-8">
                @if (count($headings) > 1)
                    <details class="mb-10 border-y border-safari-200 py-4 lg:hidden">
                        <summary class="journal-kicker flex cursor-pointer list-none items-center justify-between text-safari-700 [&::-webkit-details-marker]:hidden">{{ trans_choice('{1} In this article · :count section|[2,*] In this article · :count sections', count($headings), ['count' => count($headings)]) }} <span>+</span></summary>
                        <ol class="mt-4 space-y-2">
                            @foreach ($headings as $heading)
                                <li><a href="#{{ $heading['id'] }}" class="flex gap-3 text-[15px] text-ink-700 hover:text-safari-700"><span class="font-display font-semibold text-safari-500">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span>{{ $heading['title'] }}</span></a></li>
                            @endforeach
                        </ol>
                    </details>
                @endif

                <div class="journal-body">{!! $article['html'] !!}</div>

                @if ($post->tags)
                    <div class="mt-14 flex flex-wrap items-center gap-2">
                        <span class="journal-kicker mr-2 text-safari-700">{{ __('Tags') }}</span>
                        @foreach ($post->tags as $tag)
                            <a href="{{ route('blog.index', ['q' => $tag]) }}" class="journal-share">{{ $tag }}</a>
                        @endforeach
                    </div>
                @endif

                <div class="mt-10 flex items-start gap-5 border-y border-safari-200 py-8">
                    @if ($logoUrl = \App\Models\Setting::logoUrl())
                        <span class="flex h-16 w-16 flex-shrink-0 items-center justify-center rounded-full bg-white p-2 ring-1 ring-safari-200"><img src="{{ $logoUrl }}" alt="" class="max-h-full max-w-full object-contain"></span>
                    @endif
                    <div>
                        <p class="journal-kicker text-safari-700">{{ __('Written by') }}</p>
                        <p class="mt-2 font-display text-xl text-ink-900">{{ $post->author_name ?: __('Serengeti Kingdom Adventures') }}</p>
                        <p class="mt-2 text-[15px] leading-relaxed text-ink-600">{{ __('Safari specialists based in Arusha, Tanzania, planning private safaris, Kilimanjaro climbs and Zanzibar holidays for more than ten years.') }}</p>
                        <a href="{{ route('pages.show', 'about-us') }}" class="journal-link mt-4">{{ __('Meet our team') }}</a>
                    </div>
                </div>

                <div id="article-end" class="mt-16 flex items-center justify-center gap-4 text-safari-400" aria-hidden="true">
                    <span class="h-px w-16 bg-safari-200"></span><span class="font-display text-xl">✦</span><span class="h-px w-16 bg-safari-200"></span>
                </div>

                {{-- Plan your own --}}
                <div class="mt-14 grid overflow-hidden bg-espresso-950 text-white sm:grid-cols-5">
                    <div class="p-8 sm:col-span-3 sm:p-10">
                        <p class="journal-kicker text-safari-300">{{ __('Your Journey Starts Here') }}</p>
                        <p class="mt-4 font-display text-3xl font-light italic leading-tight">{{ __('Ready for your own story?') }}</p>
                        <p class="mt-4 text-[15px] leading-relaxed text-white/70">{{ __('Our team in Arusha will turn this inspiration into a private itinerary, built around your dates and the way you like to travel.') }}</p>
                        <div class="mt-7 flex flex-wrap gap-3">
                            <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Plan Your Safari') }}</a>
                            <a href="{{ route('tours.index') }}" class="btn-outline-light">{{ __('Browse Safari Tours') }}</a>
                        </div>
                    </div>
                    @if ($heroMedia)
                        <div class="relative hidden sm:col-span-2 sm:block">
                            <img src="{{ $heroMedia->getUrl('card') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-80">
                        </div>
                    @endif
                </div>
            </article>
        </div>

        {{-- Previous / next --}}
        @if ($newer || $older)
            <nav aria-label="{{ __('More stories') }}" class="border-t border-safari-200">
                <div class="mx-auto grid max-w-6xl sm:grid-cols-2">
                    @foreach ([['post' => $older, 'label' => __('Previous story'), 'align' => 'text-left'], ['post' => $newer, 'label' => __('Next story'), 'align' => 'sm:text-right']] as $link)
                        @if ($link['post'])
                            <a href="{{ route('blog.show', $link['post']->slug) }}" class="group block px-4 py-10 transition hover:bg-white sm:px-8 {{ $link['align'] }} {{ $loop->last ? 'sm:border-l sm:border-safari-200' : '' }}">
                                <p class="journal-kicker text-safari-700">{{ $link['label'] }}</p>
                                <p class="mt-3 font-display text-xl font-light leading-snug text-ink-900 group-hover:text-safari-700 sm:text-2xl">{{ $link['post']->title }}</p>
                            </a>
                        @else
                            <span></span>
                        @endif
                    @endforeach
                </div>
            </nav>
        @endif
    </div>

    {{-- Related reading --}}
    @if ($related->isNotEmpty())
        <section class="bg-safari-50 py-20 lg:py-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-12 flex items-end justify-between gap-6 border-b border-safari-200 pb-6">
                    <h2 data-seo-ignore class="font-display text-3xl font-light italic text-ink-900 sm:text-4xl">{{ __('Continue Reading') }}</h2>
                    <a href="{{ route('blog.index') }}" class="journal-link">{{ __('All stories') }}</a>
                </div>
                <div class="grid grid-cols-1 gap-x-10 gap-y-16 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $relatedPost)
                        <x-blog-card :post="$relatedPost" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layout>

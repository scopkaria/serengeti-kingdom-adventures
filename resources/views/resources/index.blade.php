@php
    use App\Support\Seo\StaticPages;
    use App\Support\SiteImages;

    $categoryIcons = ['logos' => 'sparkles', 'photos' => 'camera', 'videos' => 'camera', 'brochures' => 'document-text', 'presentations' => 'briefcase', 'other' => 'arrow-down-tray'];
    $input = 'w-full rounded-sm border border-safari-200 bg-white px-4 py-3.5 text-[15px] text-ink-900 placeholder:text-ink-500 focus:border-safari-500 focus:outline-none focus:ring-1 focus:ring-safari-500';
    $chip = 'rounded-full border px-4 py-2 text-[13px] font-medium transition';

    $jsonLd = collect([
        \App\Support\Seo::breadcrumbs([
            ['name' => __('Home'), 'url' => route('home')],
            ['name' => __('Resources'), 'url' => route('resources.index')],
        ]),
        [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => StaticPages::title('resources'),
            'description' => StaticPages::description('resources'),
            'url' => route('resources.index'),
            'inLanguage' => app()->getLocale(),
            'hasPart' => $downloads->map(fn ($download) => array_filter([
                '@type' => in_array($download->category, ['logos', 'photos'], true) ? 'ImageObject' : 'CreativeWork',
                'name' => $download->title,
                'description' => $download->description ?: null,
                'thumbnailUrl' => $download->previewUrl('card'),
            ]))->values()->all(),
        ],
    ])->map(fn (array $data) => view('components.json-ld', ['data' => $data])->render())->implode("\n");
@endphp

<x-layout
    :title="StaticPages::title('resources')"
    :description="StaticPages::description('resources')"
    :canonical="route('resources.index')"
    :image="StaticPages::ogImageUrl('resources') ?? $heroImage"
    :jsonLd="$jsonLd"
>
    {{-- Hero --}}
    <section class="relative isolate overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="{{ SiteImages::alt('resources_hero', __('Serengeti Kingdom Adventures media kit')) }}" fetchpriority="high" class="absolute inset-0 -z-10 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-espresso-950/90 via-espresso-950/65 to-espresso-950/25"></div>

        <div class="mx-auto max-w-7xl px-6 pb-32 pt-16 sm:px-8 sm:pt-20 lg:px-12 lg:pb-40 lg:pt-24">
            <nav aria-label="{{ __('Breadcrumb') }}" class="text-[11px] font-semibold uppercase tracking-[0.18em] text-white/60">
                <a href="{{ route('home') }}" class="transition hover:text-white">{{ __('Home') }}</a>
                <span class="mx-2">/</span>
                <span class="text-safari-300">{{ __('Resources') }}</span>
            </nav>
            <p class="label-caps mt-8 text-safari-300">{{ __('Media Kit') }}</p>
            <h1 class="mt-4 max-w-2xl font-display text-4xl font-normal italic leading-[1.1] text-white sm:text-5xl">{{ __('Logos, Photos & Videos to Download') }}</h1>
            <p class="mt-5 max-w-xl text-base font-light leading-relaxed text-white/85 sm:text-lg">{{ __('Everything you need to share Serengeti Kingdom Adventures: our logo in every version, safari photos, videos and brochures. For travel partners, press and guests.') }}</p>
        </div>
    </section>

    <div
        x-data="{
            remembered: null,
            pending: null,
            sending: false,
            message: @js(session('resources_status')),
            error: '',
            category: 'all',
            init() {
                try { this.remembered = JSON.parse(localStorage.getItem('es_resources') || 'null'); } catch { this.remembered = null; }

                // Sent back here by a download link: continue to that download once unlocked.
                const id = new URLSearchParams(window.location.search).get('download');
                const link = id ? this.$root.querySelector('[data-download-id=&quot;' + CSS.escape(id) + '&quot;]') : null;
                if (!link) { return; }
                this.pending = link.href;
                history.replaceState(null, '', window.location.pathname + '#unlock');

                // Already subscribed (the cookie was lost): unlock again quietly, once.
                let retried = false;
                try { retried = sessionStorage.getItem('es_resources_retry') === id; sessionStorage.setItem('es_resources_retry', id); } catch {}
                if (this.remembered && !retried) {
                    this.unlock(this.remembered.name, this.remembered.email);
                } else {
                    this.remembered = null;
                    this.$nextTick(() => document.getElementById('resources-name')?.focus());
                }
            },
            ask(event, link) {
                if (this.remembered) { return; }
                event.preventDefault();
                this.pending = link.href;
                document.getElementById('unlock')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                this.$nextTick(() => document.getElementById('resources-name')?.focus({ preventScroll: true }));
            },
            forget() {
                this.remembered = null;
                this.message = '';
                try { localStorage.removeItem('es_resources'); } catch {}
                this.$nextTick(() => document.getElementById('resources-name')?.focus());
            },
            async unlock(name, email) {
                const form = this.$refs.form;
                const body = new FormData(form);
                body.set('name', name);
                body.set('email', email);
                this.sending = true;
                this.error = '';
                try {
                    const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        this.error = (data.errors && Object.values(data.errors)[0][0]) || data.message || form.dataset.errorMessage;
                        this.remembered = null;
                        return;
                    }
                    this.remembered = { name, email };
                    this.message = data.message;
                    try {
                        localStorage.setItem('es_resources', JSON.stringify(this.remembered));
                        localStorage.setItem('es_newsletter_subscribed', '1');
                    } catch {}
                    if (this.pending) { window.location = this.pending; }
                } catch {
                    this.error = form.dataset.errorMessage;
                } finally {
                    this.sending = false;
                }
            },
        }"
        class="bg-safari-50 pb-20 lg:pb-28"
    >
        {{-- Subscribe once, download everything: a card overlapping the hero --}}
        <section id="unlock" class="relative z-10 mx-auto -mt-20 max-w-7xl scroll-mt-32 px-6 sm:px-8 lg:-mt-24 lg:px-12">
            <div class="grid overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-safari-100 lg:grid-cols-5">
                <div class="bg-espresso-900 p-8 text-white sm:p-10 lg:col-span-2">
                    <p class="label-caps text-safari-300">{{ __('Free for subscribers') }}</p>
                    <h2 class="mt-3 font-display text-2xl italic leading-snug sm:text-3xl">{{ __('Subscribe once, download everything') }}</h2>
                    <ul class="mt-6 space-y-3 text-[15px] text-white/85">
                        @foreach ([__('Our logo in every version'), __('High-resolution photos and videos'), __('Brochures and presentations'), __('Unsubscribe at any time')] as $point)
                            <li class="flex items-start gap-3">
                                <x-feature-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-safari-300" />
                                <span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="flex flex-col justify-center p-8 sm:p-10 lg:col-span-3">
                    <form x-ref="form" x-show="!remembered" method="POST" action="{{ route('resources.unlock') }}" data-error-message="{{ __('Something went wrong. Please try again.') }}" @submit.prevent="unlock($el.elements.name.value, $el.elements.email.value)" class="relative">
                        <p class="text-[15px] leading-relaxed text-ink-700">{{ __('Leave your name and email to open every download on this page. You will also receive our newsletter with new journeys and offers, and can unsubscribe at any time.') }}</p>
                        <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <div class="mt-6 grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="sr-only" for="resources-name">{{ __('Your name') }}</label>
                                <input type="text" id="resources-name" name="name" required maxlength="100" autocomplete="name" placeholder="{{ __('Your name') }}" class="{{ $input }}">
                            </div>
                            <div>
                                <label class="sr-only" for="resources-email">{{ __('Email address') }}</label>
                                <input type="email" id="resources-email" name="email" required maxlength="255" autocomplete="email" placeholder="{{ __('Email address') }}" class="{{ $input }}">
                            </div>
                        </div>
                        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <button type="submit" class="btn-solid justify-center px-8 py-3.5" :disabled="sending">
                                <x-feature-icon name="arrow-down-tray" class="h-4 w-4" />
                                <span x-text="sending ? @js(__('Opening…')) : (pending ? @js(__('Subscribe and download')) : @js(__('Open all downloads')))">{{ __('Open all downloads') }}</span>
                            </button>
                            <a href="{{ route('pages.show', 'privacy-policy') }}" class="text-xs text-ink-500 underline underline-offset-2 hover:text-ink-900">{{ __('Privacy Policy') }}</a>
                        </div>
                        <p x-show="error" x-cloak x-text="error" class="mt-3 text-sm text-red-700" role="alert"></p>
                    </form>

                    <div x-show="remembered" x-cloak role="status" aria-live="polite">
                        <p class="flex items-start gap-3 text-[17px] text-ink-900">
                            <x-feature-icon name="check-circle" class="mt-0.5 h-6 w-6 shrink-0 text-safari-600" />
                            <span x-text="message || (@js(__('Welcome back')) + (remembered ? ', ' + remembered.name : '') + '. ' + @js(__('Every download is open to you.')))"></span>
                        </p>
                        <p x-show="sending" class="mt-3 text-sm text-ink-500">{{ __('Opening…') }}</p>
                        <button type="button" @click="forget()" class="mt-4 text-xs text-ink-500 underline underline-offset-2 hover:text-ink-900">
                            {{ __('Not you?') }} <span x-text="remembered ? remembered.email : ''"></span> &middot; {{ __('Use another email') }}
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- Downloads --}}
        <section class="mx-auto mt-16 max-w-7xl px-6 sm:px-8 lg:mt-20 lg:px-12">
            @if ($downloads->isEmpty())
                <div class="mx-auto max-w-2xl rounded-2xl bg-white p-10 text-center ring-1 ring-safari-100">
                    <x-feature-icon name="arrow-down-tray" class="mx-auto h-8 w-8 text-safari-500" />
                    <p class="mt-4 font-display text-2xl italic text-ink-900">{{ __('New downloads are on their way.') }}</p>
                    <p class="mt-3 text-ink-700">{{ __('Need our logo or photos now? Get in touch and we will send them to you.') }}</p>
                    <a href="{{ route('pages.show', 'contact-us') }}" class="btn-solid mt-6">{{ __('Contact Us') }}</a>
                </div>
            @else
                <div class="flex flex-col gap-6 border-b border-safari-200 pb-6 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p class="eyebrow">{{ __('Media Kit') }}</p>
                        <h2 class="mt-3 font-display text-3xl italic text-ink-900">{{ __('All downloads') }}</h2>
                    </div>
                    @if (count($categories) > 1)
                        <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Filter by type') }}">
                            <button type="button" @click="category = 'all'" :aria-pressed="(category === 'all').toString()" :class="category === 'all' ? 'border-espresso-950 bg-espresso-950 text-white' : 'border-safari-200 bg-white text-ink-800 hover:border-safari-500'" class="{{ $chip }}">{{ __('All') }} <span class="opacity-60">{{ $downloads->count() }}</span></button>
                            @foreach ($categories as $key => $label)
                                <button type="button" @click="category = @js($key)" :aria-pressed="(category === @js($key)).toString()" :class="category === @js($key) ? 'border-espresso-950 bg-espresso-950 text-white' : 'border-safari-200 bg-white text-ink-800 hover:border-safari-500'" class="{{ $chip }}">{{ __($label) }} <span class="opacity-60">{{ $downloads->where('category', $key)->count() }}</span></button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($downloads as $download)
                        @php
                            $thumb = $download->previewUrl('thumb');
                            $card = $download->previewUrl('card');
                            $isLogo = $download->category === 'logos';
                        @endphp
                        <li x-show="category === 'all' || category === @js($download->category)" class="group flex flex-col overflow-hidden rounded-xl bg-white ring-1 ring-safari-100 transition duration-300 hover:shadow-lg">
                            <div @class(['relative flex aspect-[4/3] items-center justify-center overflow-hidden', 'bg-white p-6' => $isLogo, 'bg-safari-100' => ! $isLogo])>
                                @if ($thumb)
                                    <img
                                        src="{{ $thumb }}"
                                        @if ($card && $card !== $thumb) srcset="{{ $thumb }} 480w, {{ $card }} 960w" sizes="(min-width: 1280px) 300px, (min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" @endif
                                        alt="{{ $download->title }}"
                                        width="480"
                                        height="360"
                                        loading="lazy"
                                        decoding="async"
                                        @class(['h-full w-full transition duration-500', 'object-contain' => $isLogo, 'object-cover group-hover:scale-105' => ! $isLogo, 'object-top' => ! in_array($download->category, ['logos', 'photos', 'videos'], true)])
                                    >
                                @else
                                    <x-feature-icon :name="$categoryIcons[$download->category] ?? 'arrow-down-tray'" class="h-10 w-10 text-safari-400" />
                                @endif
                                @if ($download->category === 'videos')
                                    <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white/90 text-espresso-950 shadow-lg"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="ml-0.5 h-5 w-5"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14Z" /></svg></span>
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col border-t border-safari-100 p-5">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-safari-600">{{ $download->categoryLabel() }}</p>
                                <h3 class="mt-2 font-display text-xl leading-snug text-ink-900">{{ $download->title }}</h3>
                                @if ($download->description)
                                    <p class="mt-2 text-sm leading-relaxed text-ink-700">{{ $download->description }}</p>
                                @endif
                                <div class="mt-auto flex items-center justify-between gap-3 pt-5">
                                    <span class="whitespace-nowrap text-[11px] font-semibold uppercase tracking-[0.1em] text-ink-500">{{ $download->fileLabel() }}</span>
                                    <a href="{{ route('resources.download', $download) }}" data-download-id="{{ $download->id }}" rel="nofollow" @click="ask($event, $el)" class="inline-flex items-center gap-2 rounded-sm border border-espresso-950 px-4 py-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-espresso-950 transition hover:bg-espresso-950 hover:text-white">
                                        <x-feature-icon name="arrow-down-tray" class="h-3.5 w-3.5" />
                                        {{ $download->external_url && ! $download->file() ? __('Open') : __('Download') }}
                                    </a>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <p class="mt-14 text-center text-ink-700">
                    {{ __('Need another format or a high-resolution file?') }}
                    <a href="{{ route('pages.show', 'contact-us') }}" class="font-semibold text-safari-700 underline underline-offset-4 hover:text-safari-900">{{ __('Contact us') }}</a>
                </p>
            @endif
        </section>
    </div>
</x-layout>

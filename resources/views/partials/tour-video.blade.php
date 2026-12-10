{{-- The tour's or ride's video: a file from the media library, or an Instagram/YouTube link that loads on a click. Needs $tour and $heroImage. --}}
@php
    $tourVideo = $tour->getFirstMedia('video');
    $videoEmbedUrl = $tourVideo ? null : $tour->videoEmbedUrl();
    $videoPoster = $tourVideo ? \App\Support\MediaPreview::poster($tourVideo) : null;
@endphp

@if ($tourVideo || $videoEmbedUrl)
    <h2 id="video" class="mt-12 scroll-mt-28 font-display text-2xl font-semibold text-ink-900">{{ $videoHeading ?? __('Watch the Tour') }}</h2>
    @if ($tourVideo)
        <video
            src="{{ $tourVideo->getUrl() }}"
            @if ($videoPoster) poster="{{ $videoPoster }}" @endif
            controls
            playsinline
            preload="metadata"
            class="mt-6 w-full rounded-lg bg-espresso-950"
            data-tour-video
        ></video>
    @else
        {{-- The player loads only when the visitor asks for it, so Instagram and YouTube set no cookies before then. --}}
        <div x-data="{ open: document.documentElement.dataset.consentFunctional === 'true' || /es_consent=[^;]*%22functional%22%3Atrue/.test(document.cookie) }" x-on:consent:chosen.document="open = open || $event.detail.functional" class="mx-auto mt-6 {{ $tour->videoIsPortrait() ? 'max-w-sm' : '' }}" data-tour-video-embed>
            <div class="relative overflow-hidden rounded-lg bg-espresso-950 {{ $tour->videoIsPortrait() ? 'aspect-[9/16]' : 'aspect-video' }}">
                <template x-if="open">
                    <iframe src="{{ $videoEmbedUrl }}" title="{{ __('Video of :tour', ['tour' => $tour->name]) }}" class="absolute inset-0 h-full w-full" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen loading="lazy"></iframe>
                </template>
                <button type="button" x-show="! open" @click="open = true" class="group absolute inset-0 flex flex-col items-center justify-center gap-4 p-6 text-center text-white">
                    @if ($heroImage)
                        <img src="{{ $heroImage }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-50">
                    @endif
                    <span class="relative flex h-16 w-16 items-center justify-center rounded-full border border-white/60 bg-espresso-950/40 transition group-hover:border-safari-400 group-hover:bg-safari-500">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="ml-1 h-7 w-7" aria-hidden="true"><path d="M6.3 2.84A1.5 1.5 0 0 0 4 4.11v11.78a1.5 1.5 0 0 0 2.3 1.27l9.34-5.89a1.5 1.5 0 0 0 0-2.54L6.3 2.84Z" /></svg>
                    </span>
                    <span class="relative font-display text-xl italic">{{ __('Play video') }}</span>
                    <span class="relative max-w-[16rem] text-xs text-white/75">{{ $tour->videoIsPortrait() ? __('Plays from Instagram, which may set its own cookies.') : __('Plays from YouTube, which may set its own cookies.') }}</span>
                </button>
            </div>
        </div>
    @endif
@endif

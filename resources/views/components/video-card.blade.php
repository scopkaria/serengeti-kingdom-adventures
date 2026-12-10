@props(['video'])

@php
    $videoTitle = $video->name ?: \App\Support\MediaPreview::alt($video);
    $videoPoster = \App\Support\MediaPreview::poster($video, 'card');
@endphp

<figure x-data="{ playing: false }" class="group relative aspect-video overflow-hidden bg-espresso-800">
    <video
        x-ref="player"
        src="{{ $video->getUrl() }}"
        @if ($videoPoster) poster="{{ $videoPoster }}" @endif
        preload="none"
        playsinline
        :controls="playing"
        @ended="playing = false"
        class="h-full w-full object-cover"
    ></video>
    <button
        type="button"
        x-show="! playing"
        @click="playing = true; $refs.player.play()"
        class="absolute inset-0 flex items-end bg-gradient-to-t from-espresso-950/85 via-espresso-950/10 to-transparent p-6 text-left"
    >
        <span class="sr-only">{{ __('Play video') }}:</span>
        <span class="flex items-center gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-white/50 text-white transition group-hover:border-safari-400 group-hover:bg-safari-400">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="ml-0.5 h-5 w-5" aria-hidden="true"><path d="M6.3 2.84A1.5 1.5 0 0 0 4 4.11v11.78a1.5 1.5 0 0 0 2.3 1.27l9.34-5.89a1.5 1.5 0 0 0 0-2.54L6.3 2.84Z" /></svg>
            </span>
            <span class="font-display text-xl italic leading-snug text-white">{{ $videoTitle }}</span>
        </span>
    </button>
</figure>

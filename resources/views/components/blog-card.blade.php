@props(['post'])

@php
    $media = $post->getFirstMedia('featured_image');
    $image = $media?->getUrl('card');
    $alt = \App\Support\Seo::altText($media, $post->title);
@endphp

{{-- Journal card: photo, date and reading time, serif title, standfirst. --}}
<a {{ $attributes->class('group flex h-full flex-col') }} href="{{ route('blog.show', $post->slug) }}" data-seo-card>
    <div class="relative aspect-[4/3] flex-shrink-0 overflow-hidden bg-safari-100">
        @if ($image)
            <img src="{{ $image }}" alt="{{ $alt }}" loading="lazy" class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-[1.04]">
        @endif
        <div class="absolute inset-0 bg-espresso-950/0 transition duration-500 group-hover:bg-espresso-950/10"></div>
        @if ($post->topicLabel())
            <span class="absolute left-4 top-4 bg-white/95 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.18em] text-safari-700">{{ $post->topicLabel() }}</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col pt-6">
        <p class="journal-meta">
            @if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time><span aria-hidden="true">·</span>@endif
            <span>{{ __(':minutes min read', ['minutes' => $post->readingMinutes()]) }}</span>
        </p>
        <h3 class="mt-3 font-display text-[1.65rem] font-light leading-[1.15] text-ink-900 transition group-hover:text-safari-700">
            {{ $post->title }}
        </h3>
        @if ($standfirst = $post->standfirst(200))
            <p class="mt-3 line-clamp-3 text-[15px] leading-relaxed text-ink-600">{{ $standfirst }}</p>
        @endif
        <span class="journal-link mt-auto pt-5">{{ __('Read the story') }}</span>
    </div>
</a>

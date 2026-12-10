@props(['size' => 'md', 'tone' => 'dark'])

@php
    $links = \App\Support\SocialLinks::all();
    $box = $size === 'sm' ? 'h-7 w-7' : 'h-10 w-10';
    $icon = $size === 'sm' ? 'h-3.5 w-3.5' : 'h-4 w-4';
    $colours = $tone === 'light'
        ? 'bg-safari-50 text-safari-700 hover:bg-safari-600 hover:text-white'
        : 'bg-white/5 text-safari-200 ring-1 ring-white/10 hover:bg-safari-600 hover:text-white';
@endphp

{{-- The social media and review pages from Settings → General Settings. --}}
@if ($links)
    <ul {{ $attributes->class(['flex flex-wrap items-center', $size === 'sm' ? 'gap-1.5' : 'gap-2.5']) }}>
        @foreach ($links as $key => $link)
            <li>
                <a href="{{ $link['url'] }}" target="_blank" rel="noopener" data-social="{{ $key }}" class="flex {{ $box }} items-center justify-center rounded-full transition {{ $colours }}" aria-label="{{ __('Serengeti Kingdom Adventures on :network', ['network' => $link['label']]) }}" title="{{ $link['label'] }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="{{ $icon }}" aria-hidden="true"><path d="{{ $link['icon'] }}" /></svg>
                </a>
            </li>
        @endforeach
    </ul>
@endif

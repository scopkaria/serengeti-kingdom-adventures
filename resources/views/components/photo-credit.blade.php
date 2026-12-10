@props(['media' => null])

{{-- Photographer credit for freely licensed photos (stored on the media as "credit" and "credit_url"). --}}
@if ($media?->getCustomProperty('credit'))
    <p {{ $attributes->class('text-[10px] leading-tight text-white/60') }}>
        {{ __('Photo') }}:
        @if ($media->getCustomProperty('credit_url'))
            <a href="{{ $media->getCustomProperty('credit_url') }}" target="_blank" rel="noopener nofollow" class="underline decoration-white/30 hover:text-white">{{ $media->getCustomProperty('credit') }}</a>
        @else
            {{ $media->getCustomProperty('credit') }}
        @endif
    </p>
@endif

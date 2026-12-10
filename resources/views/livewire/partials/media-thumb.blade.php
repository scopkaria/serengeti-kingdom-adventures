{{-- A preview of one media file: the picture, or for a video its poster (or first frame). --}}
@if (\App\Support\MediaPreview::isVideo($item))
    @php
        $poster = \App\Support\MediaPreview::poster($item, $conversion);
    @endphp
    <video src="{{ $item->getUrl() }}{{ $poster ? '' : '#t=1' }}" @if ($poster) poster="{{ $poster }}" @endif preload="metadata" muted playsinline controls style="display:block;max-width:100%;max-height:170px;width:100%;height:100%;object-fit:cover;background:#000;border-radius:.4rem"></video>
@else
    <img src="{{ \App\Support\MediaPreview::url($item, $conversion) }}" alt="{{ \App\Support\MediaPreview::alt($item) }}">
@endif

<div class="mlp">
    <style>
        .mlp { flex: 1; min-height: 0; width: 100%; display: flex; flex-direction: column; }
        .mlp-bar { flex-shrink: 0; display: flex; gap: .75rem; align-items: center; padding-bottom: .75rem; }
        .mlp-bar input[type=text] { flex: 1; border: 1px solid rgba(128,128,128,.4); background: transparent; color: inherit; border-radius: .5rem; padding: .5rem .75rem; font-size: .875rem; }
        .mlp-upload { cursor: pointer; border: 1px solid rgba(128,128,128,.4); border-radius: .5rem; padding: .5rem .9rem; font-size: .875rem; font-weight: 600; white-space: nowrap; }
        .mlp-body { flex: 1; display: flex; gap: 1.25rem; min-height: 0; }
        .mlp-grid { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); grid-auto-rows: min-content; gap: 20px; align-content: start; padding: 4px; }
        .mlp-tile { position: relative; display: block; width: 100%; aspect-ratio: 1 / 1; padding: 0; border: 0; background: rgba(128,128,128,.15); cursor: pointer; overflow: hidden; }
        .mlp-tile img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; }
        .mlp-pager { grid-column: 1 / -1; display: flex; align-items: center; justify-content: center; gap: 1rem; padding: .5rem 0; font-size: .8rem; }
        .mlp-pager button { border: 1px solid rgba(128,128,128,.4); border-radius: .5rem; padding: .35rem .8rem; font-weight: 600; cursor: pointer; }
        .mlp-pager button:disabled { opacity: .4; cursor: default; }
        .mlp-tile.is-selected { outline: 4px solid #d97706; outline-offset: -4px; }
        .mlp-check { position: absolute; top: 6px; right: 6px; width: 22px; height: 22px; border-radius: 50%; background: #d97706; color: #fff; display: none; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; }
        .mlp-tile.is-selected .mlp-check { display: flex; }
        .mlp-side { width: 260px; flex-shrink: 0; min-height: 0; overflow-y: auto; overscroll-behavior: contain; border-left: 1px solid rgba(128,128,128,.3); padding-left: 1rem; font-size: .8rem; }
        .mlp-side img { width: 100%; max-height: 180px; object-fit: contain; background: rgba(128,128,128,.15); margin-bottom: .75rem; }
        .mlp-side dt { font-weight: 600; margin-top: .5rem; opacity: .7; }
        .mlp-side dd { margin: 0; word-break: break-all; }
        .mlp-foot { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding-top: .75rem; margin-top: .75rem; border-top: 1px solid rgba(128,128,128,.3); }
        @media (max-width: 720px) { .mlp-side { display: none; } }
    </style>

    <div class="mlp-bar">
        <input type="text" wire:model.live.debounce.400ms="search" placeholder="Search media by title...">
        <label class="mlp-upload">
            <span wire:loading.remove wire:target="uploads">Upload files</span>
            <span wire:loading wire:target="uploads">Uploading&hellip;</span>
            <input type="file" wire:model="uploads" accept="{{ $accept === 'video' ? 'video/mp4,video/webm,video/quicktime' : 'image/*' }}" multiple style="display:none">
        </label>
    </div>
    @error('uploads.*') <p style="color:#dc2626;font-size:.8rem">{{ $message }}</p> @enderror

    <div class="mlp-body">
        @if ($media->isEmpty())
            <p style="flex:1;text-align:center;padding:3rem 0;opacity:.6">{{ $accept === 'video' ? 'No videos yet. Upload one with “Upload files”.' : 'No images found.' }}</p>
        @else
            <div class="mlp-grid">
                @foreach ($media as $item)
                    <button type="button" wire:key="m{{ $item->id }}" wire:click="select({{ $item->id }})" title="{{ $item->name }}" class="mlp-tile {{ $selectedId === $item->id ? 'is-selected' : '' }}">
                        @if ($poster = \App\Support\MediaPreview::url($item, 'thumb'))
                            <img src="{{ $poster }}" alt="{{ $item->name }}" loading="lazy">
                        @else
                            <video src="{{ $item->getUrl() }}#t=1" preload="metadata" muted playsinline style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover"></video>
                        @endif
                        @if (\App\Support\MediaPreview::isVideo($item))
                            <span style="position:absolute;left:6px;bottom:6px;padding:1px 6px;border-radius:4px;background:rgba(0,0,0,.65);color:#fff;font-size:11px;font-weight:700">&#9654; Video</span>
                        @endif
                        <span class="mlp-check">&#10003;</span>
                    </button>
                @endforeach
                @if ($media->hasPages())
                    <div class="mlp-pager">
                        <button type="button" wire:click="previousPage" @disabled($media->onFirstPage())>&larr; Previous</button>
                        <span>Page {{ $media->currentPage() }} of {{ $media->lastPage() }}</span>
                        <button type="button" wire:click="nextPage" @disabled(! $media->hasMorePages())>Next &rarr;</button>
                    </div>
                @endif
            </div>
        @endif

        <aside class="mlp-side">
            @if ($selected)
                <p style="font-weight:700;margin-bottom:.5rem">Attachment details</p>
                @if (\App\Support\MediaPreview::isVideo($selected))
                    <video src="{{ $selected->getUrl() }}" controls muted playsinline poster="{{ \App\Support\MediaPreview::poster($selected, 'card') }}" style="width:100%;max-height:180px;background:#000;margin-bottom:.75rem"></video>
                @else
                    <img src="{{ $selected->hasGeneratedConversion('card') ? $selected->getUrl('card') : $selected->getUrl() }}" alt="{{ $selected->name }}">
                @endif
                <dl>
                    <dt>Title</dt><dd>{{ $selected->name }}</dd>
                    <dt>File name</dt><dd>{{ $selected->file_name }}</dd>
                    <dt>Type</dt><dd>{{ $selected->mime_type }}</dd>
                    <dt>Size</dt><dd>{{ number_format($selected->size / 1024) }} KB</dd>
                    <dt>Uploaded</dt><dd>{{ $selected->created_at?->format('M j, Y') }}</dd>
                </dl>
            @else
                <p style="opacity:.6">Select {{ $accept === 'video' ? 'a video' : 'an image' }} to see its details.</p>
            @endif
        </aside>
    </div>

    <div class="mlp-foot">
        <span style="font-size:.8rem;opacity:.7">{{ $selected ? '1 selected' : 'Nothing selected' }}</span>
        <x-filament::button wire:click="confirm" :disabled="! $selected" wire:loading.attr="disabled" wire:target="confirm">
            Select
        </x-filament::button>
    </div>
</div>

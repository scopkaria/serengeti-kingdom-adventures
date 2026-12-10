<x-filament-panels::page>
    <div
        class="am"
        x-data="{ uploading: false, progress: 0 }"
        x-on:livewire-upload-start="uploading = true; progress = 0"
        x-on:livewire-upload-finish="uploading = false"
        x-on:livewire-upload-error="uploading = false"
        x-on:livewire-upload-progress="progress = $event.detail.progress"
    >
        <style>
            .am-drop { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; padding: 3rem 1.5rem; border: 2px dashed rgba(128,128,128,.45); border-radius: .75rem; text-align: center; cursor: pointer; }
            .am-drop:hover { border-color: rgba(217,119,6,.7); }
            .am-drop input[type=file] { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
            .am-drop-title { font-size: .95rem; }
            .am-drop-title strong { color: #d97706; }
            .am-drop-hint { font-size: .75rem; opacity: .6; }
            .am-progress-wrap { margin-top: 1rem; }
            .am-progress-bar { height: 8px; border-radius: 999px; background: rgba(128,128,128,.25); overflow: hidden; }
            .am-progress-fill { height: 100%; background: #d97706; transition: width .2s ease; }
            .am-progress-label { margin-top: .35rem; font-size: .75rem; opacity: .7; }
            .am-actions { display: flex; gap: .75rem; margin-top: 1.25rem; }
            .am-grid-heading { margin-top: 2.5rem; margin-bottom: .75rem; font-size: .95rem; font-weight: 600; }
            .am-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); grid-auto-rows: min-content; gap: 16px; }
            .am-tile { position: relative; aspect-ratio: 1 / 1; border-radius: .5rem; overflow: hidden; background: rgba(128,128,128,.15); border: 1px solid rgba(128,128,128,.3); }
            .am-tile img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
            .am-empty { font-size: .85rem; opacity: .6; padding: 1rem 0; }
        </style>

        <label class="am-drop">
            <input type="file" wire:model="uploads" accept="image/*,video/mp4,video/webm,video/quicktime" multiple>
            <span class="am-drop-title">Drag &amp; drop your files or <strong>browse</strong></span>
            <span class="am-drop-hint">You can select multiple images at once. 10MB max per file.</span>
        </label>

        @error('uploads.*') <p style="color:#f87171;font-size:.8rem;margin-top:.5rem">{{ $message }}</p> @enderror

        <div class="am-progress-wrap" x-show="uploading" x-cloak>
            <div class="am-progress-bar">
                <div class="am-progress-fill" x-bind:style="`width: ${progress}%`"></div>
            </div>
            <p class="am-progress-label" x-text="`Uploading… ${progress}%`"></p>
        </div>

        <div class="am-actions">
            <x-filament::button tag="a" href="{{ $this->libraryUrl() }}" color="gray">
                Back to Media Library
            </x-filament::button>
        </div>

        <h3 class="am-grid-heading">Recently added</h3>
        @if ($this->recentUploads->isEmpty())
            <p class="am-empty">Nothing uploaded yet — your images will appear here as soon as they finish uploading.</p>
        @else
            <div class="am-grid">
                @foreach ($this->recentUploads as $item)
                    <div class="am-tile" wire:key="am{{ $item->id }}">
                        @if ($preview = \App\Support\MediaPreview::url($item, 'thumb'))
                            <img src="{{ $preview }}" alt="{{ $item->name }}" loading="lazy">
                        @else
                            <video src="{{ $item->getUrl() }}#t=1" preload="metadata" muted playsinline style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover"></video>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>

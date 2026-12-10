<div class="mf" x-effect="document.body.style.overflow = $wire.pickerOpen ? 'hidden' : ''">
    <style>
        .mf-box { position: relative; display: inline-flex; align-items: center; justify-content: center; min-width: 220px; max-width: 100%; padding: 8px; border: 1px dashed rgba(128,128,128,.55); border-radius: .75rem; background: rgba(128,128,128,.08); }
        .mf-box img { display: block; max-width: 100%; max-height: 170px; object-fit: contain; border-radius: .4rem; }
        .mf-empty { display: flex; flex-direction: column; align-items: center; gap: .35rem; padding: 1.4rem 1.6rem; font-size: .85rem; opacity: .7; text-align: center; }
        .mf-empty svg { width: 28px; height: 28px; opacity: .55; }
        .mf-actions { display: flex; gap: .6rem; margin-top: .6rem; flex-wrap: wrap; }
        .mf-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; margin-bottom: .6rem; }
        .mf-card { display: flex; flex-direction: column; gap: .3rem; }
        .mf-thumb { position: relative; aspect-ratio: 1 / 1; overflow: hidden; border-radius: .5rem; background: rgba(128,128,128,.15); border: 1px solid rgba(128,128,128,.3); }
        .mf-thumb img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .mf-x { position: absolute; top: 5px; right: 5px; width: 24px; height: 24px; border-radius: 50%; border: 0; background: rgba(0,0,0,.72); color: #fff; font-size: 15px; line-height: 24px; cursor: pointer; }
        .mf-alt { font-size: .74rem; line-height: 1.3; opacity: .75; word-break: break-word; }
        .mf-alt.is-missing { color: #d97706; opacity: 1; }
        .mf-alt button { border: 0; background: none; padding: 0; color: inherit; text-decoration: underline; cursor: pointer; font-size: inherit; }
        .mf-alt-form { display: flex; flex-direction: column; gap: .35rem; margin-top: .4rem; max-width: 420px; }
        .mf-alt-form input { width: 100%; border: 1px solid rgba(128,128,128,.45); background: transparent; color: inherit; border-radius: .45rem; padding: .4rem .6rem; font-size: .82rem; }
        .mf-alt-form div { display: flex; gap: .4rem; }
        .mf-note { margin-top: .5rem; font-size: .75rem; opacity: .7; }
        .mf-overlay { position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,.6); display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .mf-modal { width: min(1150px, 100%); max-height: 88vh; overflow: hidden; display: flex; flex-direction: column; background: #fff; color: #111827; border-radius: .9rem; padding: 1.25rem 1.5rem; box-shadow: 0 25px 50px rgba(0,0,0,.4); }
        .dark .mf-modal { background: #18181b; color: #f4f4f5; }
        .mf-head { flex-shrink: 0; display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; }
        .mf-head h3 { font-size: 1.05rem; font-weight: 700; margin: 0; }
        .mf-head p { font-size: .8rem; opacity: .65; margin: .15rem 0 0; }
        .mf-close { border: 0; background: transparent; color: inherit; font-size: 1.6rem; line-height: 1; cursor: pointer; opacity: .7; }
        .mf-picker-wrap { flex: 1; min-height: 0; display: flex; }
    </style>

    @if ($multiple)
        @if ($items->isNotEmpty())
            <div class="mf-grid">
                @foreach ($items as $item)
                    <div class="mf-card" wire:key="mf{{ $item->id }}">
                        <div class="mf-thumb">
                            @include('livewire.partials.media-thumb', ['item' => $item, 'conversion' => 'thumb'])
                            <button type="button" class="mf-x" title="Remove" wire:click="remove({{ $item->id }})" wire:confirm="Remove this image?">&times;</button>
                        </div>
                        @include('livewire.partials.media-alt', ['item' => $item])
                    </div>
                @endforeach
            </div>
        @endif
        <div class="mf-actions">
            <x-filament::button color="gray" outlined icon="heroicon-o-photo" wire:click="openPicker">{{ $items->isEmpty() ? ($accept === 'video' ? 'Add videos' : 'Add images') : ($accept === 'video' ? 'Add more videos' : 'Add more images') }}</x-filament::button>
        </div>
    @else
        @php
            $current = $items->first();
        @endphp
        @if ($current)
            <div class="mf-box">
                @include('livewire.partials.media-thumb', ['item' => $current, 'conversion' => 'card'])
            </div>
            @include('livewire.partials.media-alt', ['item' => $current])
            <div class="mf-actions">
                <x-filament::button color="gray" outlined icon="heroicon-o-arrow-path" wire:click="openPicker">Change {{ strtolower($label) }}</x-filament::button>
                <x-filament::button color="danger" outlined icon="heroicon-o-trash" wire:click="remove({{ $current->id }})" wire:confirm="Remove this image?">Remove</x-filament::button>
            </div>
        @else
            <div class="mf-box">
                <span class="mf-empty">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" /></svg>
                    {{ $accept === 'video' ? 'No video selected' : 'No image selected' }}
                </span>
            </div>
            <div class="mf-actions">
                <x-filament::button color="gray" outlined icon="heroicon-o-photo" wire:click="openPicker">Select or upload {{ strtolower($label) }}</x-filament::button>
            </div>
        @endif
    @endif

    @if ($this->isPending() && $items->isNotEmpty())
        <p class="mf-note">Attached when you save.</p>
    @endif

    @if ($pickerOpen)
        {{-- Teleported straight onto <body>: this field can be nested inside a Filament
             section/collapsible that applies a CSS transform, which would otherwise turn
             "position: fixed" relative to that ancestor instead of the real viewport —
             the popup would then sit in the wrong place and clip against the wrong box. --}}
        <template x-teleport="body">
            <div
                class="mf-overlay"
                x-on:keydown.escape.window="$wire.closePicker()"
                x-on:click.self="$wire.closePicker()"
            >
                <div class="mf-modal">
                    <div class="mf-head">
                        <div>
                            <h3>Media library</h3>
                            <p>Choose {{ $accept === 'video' ? 'a video' : 'an image' }} for “{{ $label }}”, or upload a new one.</p>
                        </div>
                        <button type="button" class="mf-close" wire:click="closePicker" aria-label="Close">&times;</button>
                    </div>
                    <div class="mf-picker-wrap">
                        <livewire:media-library-picker
                            :target-type="$targetType"
                            :target-id="$targetId"
                            :target-collection="$collection"
                            :accept="$accept"
                            :key="'picker-'.$targetType.$targetId.$collection"
                        />
                    </div>
                </div>
            </div>
        </template>
    @endif
</div>

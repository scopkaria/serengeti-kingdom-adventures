{{-- Alt text of one attached image, editable in place. --}}
@php
    $alt = $item->getCustomProperty('alt_text');
@endphp

@if ($editingAltId === $item->id)
    <form class="mf-alt-form" wire:submit="saveAlt">
        <input type="text" wire:model="altText" maxlength="250" placeholder="Describe the photo, e.g. “Elephants at the Tarangire River”" autofocus>
        <div>
            <x-filament::button size="xs" type="submit">Save alt text</x-filament::button>
            <x-filament::button size="xs" color="gray" outlined wire:click="cancelAlt">Cancel</x-filament::button>
        </div>
    </form>
@else
    <p class="mf-alt {{ blank($alt) ? 'is-missing' : '' }}">
        {{ filled($alt) ? $alt : 'No alt text yet.' }}
        <button type="button" wire:click="editAlt({{ $item->id }})">{{ filled($alt) ? 'Edit' : 'Add alt text' }}</button>
    </p>
@endif

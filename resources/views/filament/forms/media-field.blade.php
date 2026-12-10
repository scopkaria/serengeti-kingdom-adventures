<div>
    <p style="font-size:.875rem;font-weight:500;margin-bottom:.5rem">{{ $heading }}</p>
    @if ($record)
        <livewire:media-field
            :target-type="$record::class"
            :target-id="$record->getKey()"
            :collection="$collection"
            :label="$label"
            :multiple="$multiple"
            :accept="$accept ?? 'image'"
            :key="'field-'.$record::class.$record->getKey().$collection"
        />
    @elseif ($pendingType ?? null)
        <livewire:media-field
            :target-type="$pendingType"
            :target-id="0"
            :collection="$collection"
            :label="$label"
            :multiple="$multiple"
            :accept="$accept ?? 'image'"
            :key="'field-pending-'.$pendingType.$collection"
        />
    @else
        <p style="font-size:.8rem;opacity:.65">Save first, then you can add images here.</p>
    @endif
</div>

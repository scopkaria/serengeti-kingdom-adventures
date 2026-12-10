@php
    $months = \App\Filament\Resources\MediaLibraryItems\Tables\MediaLibraryItemsTable::monthOptions();
@endphp

<style>
    /*
     * Filament's own precompiled CSS wraps every grid cell in several
     * layers (button, grid-col, stack, col) that carry default padding
     * for ordinary text columns. Zero it out here so the image tile
     * fills the entire cell edge-to-edge, since this page only puts an
     * image inside those wrappers.
     */
    .fi-resource-media-library-items .fi-ta-content-grid .fi-ta-record-content {
        display: block;
        width: 100%;
        padding: 0 !important;
        margin: 0 !important;
        border: 0 !important;
        background: transparent !important;
    }

    .fi-resource-media-library-items .fi-ta-content-grid .fi-grid-col,
    .fi-resource-media-library-items .fi-ta-content-grid .fi-ta-stack,
    .fi-resource-media-library-items .fi-ta-content-grid .fi-ta-col {
        padding: 0 !important;
        margin: 0 !important;
        gap: 0 !important;
    }
</style>

<div class="mb-4 flex flex-wrap items-center gap-3">
    <select
        wire:model.live="mediaType"
        class="fi-input rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800"
    >
        <option value="">All media items</option>
        <option value="image">Images</option>
        <option value="video">Video</option>
        <option value="audio">Audio</option>
        <option value="unattached">Unattached</option>
    </select>

    <select
        wire:model.live="month"
        class="fi-input rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800"
    >
        <option value="">All dates</option>
        @foreach ($months as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </select>

    <input
        type="text"
        wire:model.live.debounce.400ms="search"
        placeholder="Search media..."
        class="fi-input ml-auto min-w-[12rem] flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm sm:flex-none dark:border-gray-600 dark:bg-gray-800"
    >
</div>

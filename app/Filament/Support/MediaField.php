<?php

namespace App\Filament\Support;

use Filament\Schemas\Components\View;
use Illuminate\Database\Eloquent\Model;

class MediaField
{
    /**
     * A WordPress-style image field (thumbnail, Remove / Change buttons, popup media library)
     * bound to a media collection of the form's record. Images apply immediately; on a new
     * record they are attached when it is first saved (App\Filament\Concerns\AttachesPendingMedia).
     */
    public static function make(string $collection, string $label = 'Image', bool $multiple = false, ?string $heading = null, string $accept = 'image'): View
    {
        return View::make('filament.forms.media-field')
            ->viewData(fn (?Model $record, $livewire): array => [
                'record' => $record?->exists ? $record : null,
                // On a create page, images can be chosen before saving; they are attached on save.
                'pendingType' => ! $record?->exists && is_object($livewire) && method_exists($livewire, 'getModel') ? $livewire->getModel() : null,
                'collection' => $collection,
                'label' => $label,
                'multiple' => $multiple,
                'accept' => $accept,
                'heading' => $heading ?? ($multiple ? $label.'s' : $label),
            ])
            ->columnSpanFull();
    }
}

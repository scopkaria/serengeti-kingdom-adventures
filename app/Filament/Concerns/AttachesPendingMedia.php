<?php

namespace App\Filament\Concerns;

use Livewire\Attributes\On;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * For create pages: images chosen in a media field before the record exists are kept
 * here and copied onto the record once it has been saved.
 */
trait AttachesPendingMedia
{
    /** @var array<string, array<int, int>> collection => media ids */
    public array $pendingMedia = [];

    #[On('media-pending')]
    public function rememberPendingMedia(string $type, string $collection, int $mediaId): void
    {
        if ($type !== static::getModel()) {
            return;
        }

        $model = new ($type);
        $isSingle = $model->getMediaCollection($collection)?->singleFile ?? false;

        $this->pendingMedia[$collection] = $isSingle
            ? [$mediaId]
            : array_values(array_unique([...($this->pendingMedia[$collection] ?? []), $mediaId]));
    }

    #[On('media-pending-removed')]
    public function forgetPendingMedia(string $type, string $collection, int $mediaId): void
    {
        if ($type === static::getModel()) {
            $this->pendingMedia[$collection] = array_values(array_diff($this->pendingMedia[$collection] ?? [], [$mediaId]));
        }
    }

    protected function afterCreate(): void
    {
        foreach ($this->pendingMedia as $collection => $ids) {
            foreach ($ids as $id) {
                Media::query()->where('mime_type', 'like', 'image/%')->find($id)?->copy($this->record, $collection);
            }
        }

        $this->pendingMedia = [];
    }
}

<?php

namespace App\Livewire;

use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A WordPress-style image field: a thumbnail of what is attached, "Remove" / "Change" buttons,
 * alt text you can edit in place, and a popup media library (select or upload) opened from
 * the same button.
 *
 * On a record that is not saved yet ("pending", target id 0) the chosen images are only
 * remembered, and the create page attaches them once the record is saved
 * (App\Filament\Concerns\AttachesPendingMedia).
 */
class MediaField extends Component
{
    /**
     * These components change site media, so every request must come from a signed-in,
     * active admin (Livewire requests do not pass through the admin panel's middleware).
     */
    public function boot(): void
    {
        $user = auth('web')->user();

        abort_unless($user && $user->is_active, 403);
    }

    #[Locked]
    public string $targetType;

    #[Locked]
    public int $targetId;

    #[Locked]
    public string $collection;

    #[Locked]
    public string $label = 'Image';

    #[Locked]
    public bool $multiple = false;

    /** What the field takes: "image" or "video". */
    #[Locked]
    public string $accept = 'image';

    public bool $pickerOpen = false;

    /** @var array<int, int> media chosen for a record that is not saved yet */
    public array $pendingIds = [];

    public ?int $editingAltId = null;

    public string $altText = '';

    public function isPending(): bool
    {
        return $this->targetId === 0;
    }

    public function openPicker(): void
    {
        $this->pickerOpen = true;
    }

    public function closePicker(): void
    {
        $this->pickerOpen = false;
    }

    #[On('media-picked')]
    public function mediaPicked(string $type, int $id, string $collection): void
    {
        if ($type === $this->targetType && $id === $this->targetId && $collection === $this->collection) {
            $this->pickerOpen = false;
        }
    }

    #[On('media-pending')]
    public function mediaPending(string $type, string $collection, int $mediaId): void
    {
        if (! $this->isPending() || $type !== $this->targetType || $collection !== $this->collection) {
            return;
        }

        $this->pendingIds = $this->multiple ? array_values(array_unique([...$this->pendingIds, $mediaId])) : [$mediaId];
        $this->pickerOpen = false;
    }

    public function remove(int $mediaId): void
    {
        if ($this->isPending()) {
            $this->pendingIds = array_values(array_diff($this->pendingIds, [$mediaId]));
            $this->dispatch('media-pending-removed', type: $this->targetType, collection: $this->collection, mediaId: $mediaId);

            return;
        }

        $this->target()->getMedia($this->collection)->firstWhere('id', $mediaId)?->delete();

        if ($this->targetType === Setting::class) {
            Cache::forget('setting:logo_url');
        }
    }

    public function editAlt(int $mediaId): void
    {
        $media = $this->items()->firstWhere('id', $mediaId);

        if ($media) {
            $this->editingAltId = $mediaId;
            $this->altText = (string) $media->getCustomProperty('alt_text');
        }
    }

    public function saveAlt(): void
    {
        $this->validate(['altText' => ['nullable', 'string', 'max:250']]);

        $media = $this->items()->firstWhere('id', $this->editingAltId);
        $media?->setCustomProperty('alt_text', trim($this->altText))->save();

        $this->editingAltId = null;
        $this->altText = '';
    }

    public function cancelAlt(): void
    {
        $this->editingAltId = null;
        $this->altText = '';
    }

    protected function target(): Model
    {
        return $this->targetType::findOrFail($this->targetId);
    }

    /**
     * @return Collection<int, Media>
     */
    protected function items(): Collection
    {
        if ($this->isPending()) {
            return Media::query()->whereIn('id', $this->pendingIds)->get()
                ->sortBy(fn (Media $media) => array_search($media->id, $this->pendingIds, true))
                ->values();
        }

        return $this->target()->getMedia($this->collection);
    }

    public function render(): View
    {
        return view('livewire.media-field', [
            'items' => $this->items(),
        ]);
    }
}

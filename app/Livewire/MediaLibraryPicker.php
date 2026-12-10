<?php

namespace App\Livewire;

use App\Models\MediaLibraryEntry;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaLibraryPicker extends Component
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

    use WithFileUploads, WithPagination;

    #[Locked]
    public string $targetType;

    #[Locked]
    public int $targetId;

    #[Locked]
    public string $targetCollection;

    /** What the field takes: "image" or "video". */
    #[Locked]
    public string $accept = 'image';

    public string $search = '';

    public ?int $selectedId = null;

    /** @var array<int, mixed> */
    public array $uploads = [];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function select(int $mediaId): void
    {
        $this->selectedId = $this->selectedId === $mediaId ? null : $mediaId;
    }

    public function updatedUploads(): void
    {
        $this->validate(['uploads.*' => $this->accept === 'video'
            ? ['file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:102400']
            : ['image', 'max:10240']]);

        $library = MediaLibraryEntry::singleton();

        foreach ($this->uploads as $upload) {
            $media = $library->addMedia($upload->getRealPath())
                ->usingFileName($upload->getClientOriginalName())
                ->toMediaCollection('library', 'public');

            $this->selectedId = $media->id;
        }

        $this->uploads = [];
        $this->resetPage();
    }

    public function confirm(): void
    {
        if ($this->selectedId) {
            $this->choose($this->selectedId);
        }
    }

    public function choose(int $mediaId): void
    {
        $media = Media::query()->where('mime_type', 'like', $this->accept.'/%')->findOrFail($mediaId);

        // A record that is not saved yet: the create page attaches the image after saving.
        if ($this->targetId === 0) {
            $this->dispatch('media-pending', type: $this->targetType, collection: $this->targetCollection, mediaId: $media->id);

            return;
        }

        $target = $this->targetType::findOrFail($this->targetId);

        $media->copy($target, $this->targetCollection);

        if ($this->targetType === Setting::class && $this->targetCollection === 'logo') {
            Cache::forget('setting:logo_url');
        }

        $this->dispatch('media-picked', type: $this->targetType, id: $this->targetId, collection: $this->targetCollection);
    }

    public function render(): View
    {
        $media = Media::query()
            ->where('mime_type', 'like', $this->accept.'/%')
            ->when($this->search, fn ($query) => $query->where('name', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate(30);

        return view('livewire.media-library-picker', [
            'media' => $media,
            'selected' => $this->selectedId ? Media::find($this->selectedId) : null,
        ]);
    }
}

<?php

namespace App\Filament\Pages;

use App\Filament\Resources\MediaLibraryItems\MediaLibraryItemResource;
use App\Models\MediaLibraryEntry;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;

class UploadMedia extends Page
{
    use WithFileUploads;

    protected string $view = 'filament.pages.upload-media';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|\UnitEnum|null $navigationGroup = 'Media';

    protected static ?string $navigationLabel = 'Upload Media';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Add New Media';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    /** @var array<int, mixed> */
    public array $uploads = [];

    /**
     * Each file attaches to the library the moment its own upload finishes — there is
     * no separate "Upload" submit step, so the grid below always shows what has been
     * added without needing a page refresh.
     */
    public function updatedUploads(): void
    {
        // Photos up to 10 MB, videos (MP4, WebM, MOV) up to 100 MB.
        $this->validate(['uploads.*' => ['file', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime', 'max:102400']]);

        foreach ($this->uploads as $index => $upload) {
            if (str_starts_with((string) $upload->getMimeType(), 'image/') && $upload->getSize() > 10240 * 1024) {
                $this->addError("uploads.{$index}", 'Images may be at most 10 MB.');

                return;
            }
        }

        $library = MediaLibraryEntry::singleton();

        foreach ($this->uploads as $upload) {
            $library->addMedia($upload->getRealPath())
                ->usingFileName($upload->getClientOriginalName())
                ->toMediaCollection('library', 'public');
        }

        $this->uploads = [];
    }

    #[Computed]
    public function recentUploads(): Collection
    {
        return MediaLibraryEntry::singleton()->getMedia('library')->sortByDesc('id')->take(60)->values();
    }

    public function libraryUrl(): string
    {
        return MediaLibraryItemResource::getUrl();
    }
}

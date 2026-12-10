<?php

namespace App\Models;

use App\Support\Locales;
use Database\Factories\DownloadFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A piece of marketing material on the Resources page: a logo, brochure, flyer, magazine,
 * photo or video. The file itself is private (only subscribers download it) while its
 * preview is public. A large video can be a link to where it is hosted instead.
 *
 * A document may come in every language: the English file is in the "file" collection and
 * each translation in "file_{locale}" (e.g. "file_fr"); visitors get theirs, or English.
 * Previews follow the same pattern ("preview", "preview_fr").
 */
#[UseFactory(DownloadFactory::class)]
class Download extends Model implements HasMedia
{
    /** @use HasFactory<DownloadFactory> */
    use HasFactory, HasTranslations, InteractsWithMedia;

    /**
     * key => English label (translated when shown), in the order the page lists them.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'brand' => 'Brand Guidelines',
        'logos' => 'Logos',
        'company' => 'Company Profile',
        'brochures' => 'Brochures & Guides',
        'print' => 'Flyers & Pamphlets',
        'magazine' => 'Magazine',
        'photos' => 'Photos',
        'videos' => 'Videos',
        'presentations' => 'Presentations',
        'other' => 'Other',
    ];

    /**
     * Fields stored per language (en, fr, de, es).
     *
     * @var array<int, string>
     */
    public array $translatable = ['title', 'description'];

    protected $fillable = ['title', 'description', 'category', 'external_url', 'is_published', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
            'download_count' => 'integer',
        ];
    }

    /**
     * The media collection holding a language's file ("file" for English).
     */
    public static function fileCollection(string $locale): string
    {
        return $locale === Locales::default() ? 'file' : "file_{$locale}";
    }

    /**
     * The media collection holding a language's preview ("preview" for English).
     */
    public static function previewCollection(string $locale): string
    {
        return $locale === Locales::default() ? 'preview' : "preview_{$locale}";
    }

    /**
     * @return array<int, string>
     */
    public static function fileCollections(): array
    {
        return array_map(fn (string $locale) => static::fileCollection($locale), array_keys(Locales::all()));
    }

    /**
     * Published, with a file or a link to download.
     *
     * @param  Builder<Download>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $link) => $link->whereNotNull('external_url')->where('external_url', '!=', ''))
                ->orWhereHas('media', fn (Builder $media) => $media->whereIn('collection_name', static::fileCollections())));
    }

    public function registerMediaCollections(): void
    {
        foreach (array_keys(Locales::all()) as $locale) {
            $this->addMediaCollection(static::fileCollection($locale))->singleFile()->useDisk('local')->storeConversionsOnDisk('public');
            $this->addMediaCollection(static::previewCollection($locale))->singleFile();
        }
    }

    /**
     * Card pictures: an image file makes its own; a PDF, video or zip uses its preview image.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Max, 480, 480)->format('webp')->quality(80);
        $this->addMediaConversion('card')->fit(Fit::Max, 960, 960)->format('webp')->quality(80);
    }

    /**
     * The file in the given language (the visitor's by default), else the English one.
     */
    public function file(?string $locale = null): ?Media
    {
        return $this->getFirstMedia(static::fileCollection($locale ?? app()->getLocale()))
            ?? $this->getFirstMedia('file');
    }

    public function categoryLabel(): string
    {
        return __(self::CATEGORIES[$this->category] ?? self::CATEGORIES['other']);
    }

    /**
     * The picture on the card: the preview in the visitor's language, the English preview,
     * else the image file itself; null when there is none.
     */
    public function previewUrl(string $conversion = 'thumb'): ?string
    {
        $candidates = [
            $this->getFirstMedia(static::previewCollection(app()->getLocale())),
            $this->getFirstMedia('preview'),
            $this->file(),
        ];

        foreach ($candidates as $media) {
            if ($media && $media->hasGeneratedConversion($conversion)) {
                return $media->getUrl($conversion);
            }
        }

        return $this->getFirstMedia('preview')?->getUrl();
    }

    /**
     * "PDF · 2.4 MB", "Online link" for a hosted video, or null when there is nothing yet.
     */
    public function fileLabel(): ?string
    {
        $file = $this->file();

        if (! $file) {
            return filled($this->external_url) ? __('Online link') : null;
        }

        return mb_strtoupper(pathinfo($file->file_name, PATHINFO_EXTENSION)).' · '.Number::fileSize($file->size, precision: 1);
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\HasStandardMediaConversions;
use App\Support\Seo\StaticPages;
use App\Support\SiteImages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Setting extends Model implements HasMedia
{
    use HasStandardMediaConversions, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    protected $fillable = ['key', 'value'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
        $this->addMediaCollection('home_hero')->singleFile();
        $this->addMediaCollection('home_intro')->singleFile();
        $this->addMediaCollection('home_migration_map')->singleFile();
        $this->addMediaCollection('home_expert_photo')->singleFile();
        $this->addMediaCollection('blog_hero')->singleFile();
        $this->addMediaCollection('accommodation_hero')->singleFile();
        $this->addMediaCollection('destinations_hero')->singleFile();
        $this->addMediaCollection('tours_safari_hero')->singleFile();
        $this->addMediaCollection('tours_trekking_hero')->singleFile();
        $this->addMediaCollection('tours_zanzibar_hero')->singleFile();

        foreach ($this->shareImageCollections() as $collection) {
            $this->addMediaCollection($collection)->singleFile();
        }

        // Site images (photos and videos chosen in Media → Site Images).
        $registered = collect($this->mediaCollections)->pluck('name')->all();

        foreach (SiteImages::SLOTS as $key => $slot) {
            if (! in_array($key, $registered, true)) {
                $collection = $this->addMediaCollection($key);

                if (! SiteImages::isMultiple($key)) {
                    $collection->singleFile();
                }
            }
        }
    }

    /**
     * The share (Open Graph) images of the pages that are not records, and the site default.
     *
     * @return array<int, string>
     */
    public function shareImageCollections(): array
    {
        return StaticPages::ogCollections();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever("setting:{$key}", function () use ($key, $default) {
            return static::query()->where('key', $key)->value('value') ?? $default;
        });
    }

    /**
     * A setting in the visitor's language: the "{key}@{locale}" translation when one is
     * saved, otherwise the main-language value (or the default).
     */
    public static function translated(string $key, mixed $default = null, ?string $locale = null): mixed
    {
        $localeKey = static::localeKey($key, $locale ?? app()->getLocale());

        if ($localeKey !== $key && filled($translation = static::get($localeKey))) {
            return $translation;
        }

        return static::get($key, $default);
    }

    /**
     * The storage key of a setting for a language: the bare key for the main language,
     * "{key}@{locale}" for the others.
     */
    public static function localeKey(string $key, string $locale): string
    {
        return $locale === array_key_first(config('localization.locales')) ? $key : "{$key}@{$locale}";
    }

    /**
     * Editable copy that ships with an English default which is also an interface string:
     * a saved translation wins; otherwise the saved English text, unless it is still the
     * default, in which case the default's interface translation (lang/*.json) is used, so
     * pages keep speaking the visitor's language until someone edits the text.
     */
    public static function copy(string $key, ?string $default = null): ?string
    {
        $localeKey = static::localeKey($key, app()->getLocale());

        if ($localeKey !== $key && filled($translation = static::get($localeKey))) {
            return $translation;
        }

        $value = static::get($key);

        if (blank($value) || ($default !== null && html_entity_decode($value, ENT_QUOTES | ENT_HTML5) === html_entity_decode($default, ENT_QUOTES | ENT_HTML5))) {
            return $default === null ? $value : __($default);
        }

        return $value;
    }

    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("setting:{$key}");
    }

    /**
     * The single row that carries the site logo media (Setting is otherwise a
     * plain key/value store, but Spatie Media Library needs one concrete model
     * instance to attach files to).
     */
    public static function branding(): self
    {
        return static::query()->firstOrCreate(['key' => 'branding']);
    }

    /**
     * Read-only lookup for the frontend — doesn't create the branding row if
     * it doesn't exist yet, so an ordinary page view never writes to the DB.
     */
    public static function logoUrl(): ?string
    {
        return Cache::rememberForever('setting:logo_url', function () {
            $branding = static::query()->where('key', 'branding')->first();

            return $branding?->getFirstMediaUrl('logo') ?: null;
        });
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\HasStandardMediaConversions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

/**
 * A promotion popup: an offer or featured trip with a photo, shown to each visitor at most
 * once per "frequency_hours" while it runs. Only the highest-priority running one shows.
 */
class Promotion extends Model implements HasMedia
{
    use HasFactory, HasTranslations;
    use HasStandardMediaConversions, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    /**
     * @var array<int, string>
     */
    public array $translatable = ['eyebrow', 'title', 'text', 'button_text'];

    protected $fillable = [
        'name', 'eyebrow', 'title', 'text', 'button_text', 'button_url', 'is_active',
        'starts_at', 'ends_at', 'delay_seconds', 'frequency_hours', 'priority',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'delay_seconds' => 'integer',
            'frequency_hours' => 'integer',
            'priority' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    /**
     * @param  Builder<Promotion>  $query
     */
    public function scopeRunning(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->whereHas('media', fn (Builder $query) => $query->where('collection_name', 'image'));
    }

    /**
     * The promotion to show now, if any (a photo is required).
     */
    public static function current(): ?self
    {
        return static::query()->running()->orderByDesc('priority')->latest('id')->first();
    }

    public function imageUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('image');

        return $media ? ($media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : $media->getUrl()) : null;
    }
}

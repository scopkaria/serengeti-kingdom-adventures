<?php

namespace App\Models;

use App\Models\Concerns\HasStandardMediaConversions;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

class TeamMember extends Model implements HasMedia
{
    use HasStandardMediaConversions, HasTranslations, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    /**
     * Fields stored per language (en, fr, de, es).
     *
     * @var array<int, string>
     */
    public array $translatable = ['role', 'bio'];

    protected $fillable = ['name', 'role', 'email', 'bio', 'phone', 'sort_order', 'is_published'];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile();
    }
}

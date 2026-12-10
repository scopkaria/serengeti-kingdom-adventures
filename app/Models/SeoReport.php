<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * The latest SEO and readability analysis of one public page in one language, made by
 * App\Support\Seo\SeoAuditor from the page exactly as visitors and search engines get it.
 *
 * @property array{seo: array<int, array{id: string, label: string, status: string, text: string}>, readability: array<int, array{id: string, label: string, status: string, text: string}>}|null $checks
 */
class SeoReport extends Model
{
    public const GOOD = 'good';

    public const OK = 'ok';

    public const BAD = 'bad';

    protected $fillable = [
        'page_key', 'locale', 'subject_type', 'subject_id', 'label', 'page_type', 'url', 'status_code', 'title',
        'meta_description', 'focus_keyphrase', 'seo_score', 'readability_score', 'word_count',
        'checks', 'issues', 'analyzed_at',
    ];

    protected function casts(): array
    {
        return [
            'checks' => 'array',
            'analyzed_at' => 'datetime',
            'seo_score' => 'integer',
            'readability_score' => 'integer',
            'word_count' => 'integer',
            'status_code' => 'integer',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The traffic-light band of a 0–100 score, as Yoast and Rank Math show it: above 70
     * is good, 41–70 needs improvement, 40 or below is poor.
     */
    public static function band(?int $score): ?string
    {
        if ($score === null) {
            return null;
        }

        return match (true) {
            $score > 70 => self::GOOD,
            $score > 40 => self::OK,
            default => self::BAD,
        };
    }

    /**
     * The Filament colour of a score band.
     */
    public static function color(?int $score): string
    {
        return match (static::band($score)) {
            self::GOOD => 'success',
            self::OK => 'warning',
            self::BAD => 'danger',
            default => 'gray',
        };
    }

    public function isReachable(): bool
    {
        return $this->status_code === 200;
    }

    /**
     * @return array<int, array{id: string, label: string, status: string, text: string}>
     */
    public function problems(string $group = 'seo'): array
    {
        return array_values(array_filter(
            $this->checks[$group] ?? [],
            fn (array $check) => $check['status'] !== self::GOOD,
        ));
    }

    /**
     * Reports with a check that is not good (issues are stored as ",id,id," for exact matching).
     */
    public function scopeWithIssue(Builder $query, string $checkId): Builder
    {
        return $query->where('issues', 'like', '%,'.$checkId.',%');
    }

    public function scopeForLocale(Builder $query, string $locale): Builder
    {
        return $query->where('locale', $locale);
    }
}

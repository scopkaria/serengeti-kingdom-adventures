<?php

namespace App\Filament\Support;

use App\Models\SeoReport;
use App\Support\Translations;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * SEO and readability score columns (and a score filter) for the admin lists of page-like
 * records. Scores are those of the English page; each language has its own in the SEO
 * panel and on the SEO dashboard.
 */
class SeoColumns
{
    /**
     * @return array<int, TextColumn>
     */
    public static function make(): array
    {
        return [
            static::scoreColumn('seo_score', 'SEO'),
            static::scoreColumn('readability_score', 'Readability'),
            TextColumn::make('languages')
                ->label('Languages')
                ->state(fn (Model $record): array => collect(Translations::statusOf($record))
                    ->map(fn (bool $done, string $locale) => $locale.':'.($done ? '1' : '0'))
                    ->values()
                    ->all())
                ->badge()
                ->formatStateUsing(fn (string $state): string => strtoupper(strtok($state, ':')))
                ->color(fn (string $state): string => str_ends_with($state, ':1') ? 'success' : 'gray')
                ->tooltip('Green: translated. Grey: shows in English until translated.'),
            TextColumn::make('focus_keyphrase')
                ->label('Focus keyphrase')
                ->placeholder('—')
                ->limit(30)
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    public static function eagerLoad(Builder $query): Builder
    {
        return $query->with('seoReport');
    }

    public static function filter(): SelectFilter
    {
        return SelectFilter::make('seo_band')
            ->label('SEO score')
            ->options([
                SeoReport::GOOD => 'Good (71–100)',
                SeoReport::OK => 'Needs improvement (41–70)',
                SeoReport::BAD => 'Poor (0–40)',
                'none' => 'Not analysed',
            ])
            ->query(function (Builder $query, array $data): Builder {
                return match ($data['value'] ?? null) {
                    SeoReport::GOOD => $query->whereHas('seoReport', fn (Builder $report) => $report->where('seo_score', '>', 70)),
                    SeoReport::OK => $query->whereHas('seoReport', fn (Builder $report) => $report->whereBetween('seo_score', [41, 70])),
                    SeoReport::BAD => $query->whereHas('seoReport', fn (Builder $report) => $report->where('seo_score', '<=', 40)),
                    'none' => $query->whereDoesntHave('seoReport', fn (Builder $report) => $report->whereNotNull('seo_score')),
                    default => $query,
                };
            });
    }

    protected static function scoreColumn(string $attribute, string $label): TextColumn
    {
        return TextColumn::make($attribute)
            ->label($label)
            ->state(fn (Model $record): ?int => $record->seoReport?->{$attribute})
            ->badge()
            ->placeholder('—')
            ->color(fn (?int $state): string => SeoReport::color($state))
            ->tooltip(fn (Model $record): ?string => $record->seoReport?->analyzed_at
                ? 'English page, analysed '.$record->seoReport->analyzed_at->diffForHumans()
                : 'Not analysed yet')
            ->alignCenter();
    }
}

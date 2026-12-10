<?php

namespace App\Filament\Pages;

use App\Models\SeoReport;
use App\Models\Setting;
use App\Support\Locales;
use App\Support\Seo\SeoAuditor;
use App\Support\Seo\SeoTarget;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Overview of the SEO and readability of every public page, in every language: average
 * scores, what to fix first, duplicate titles and descriptions, and a sortable, filterable
 * list of all pages.
 */
class SeoDashboard extends Page implements HasTable
{
    use InteractsWithTable;

    /**
     * Checks that can be filtered on, by id.
     *
     * @var array<string, string>
     */
    public const ISSUES = [
        'keyphrase' => 'No focus keyphrase',
        'keyphrase_unique' => 'Keyphrase used by another page',
        'keyphrase_title' => 'Keyphrase missing from title',
        'keyphrase_meta' => 'Keyphrase missing from description',
        'keyphrase_intro' => 'Keyphrase missing from introduction',
        'keyphrase_density' => 'Keyphrase used too little or too much',
        'keyphrase_subheadings' => 'Keyphrase missing from subheadings',
        'keyphrase_images' => 'Keyphrase missing from image alt text',
        'title_width' => 'Title too long or short',
        'meta_length' => 'Meta description missing or wrong length',
        'text_length' => 'Too little text',
        'h1' => 'H1 heading problem',
        'internal_links' => 'No internal links',
        'image_alt' => 'Images without alt text',
        'og_image' => 'No share image',
        'indexable' => 'Hidden from search engines',
        'reading_ease' => 'Hard to read',
        'sentence_length' => 'Long sentences',
        'passive_voice' => 'Too much passive voice',
        'transition_words' => 'Few transition words',
    ];

    protected string $view = 'filament.pages.seo-dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|\UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'SEO Dashboard';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'SEO Dashboard';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('analyseAll')
                ->label('Analyse all pages')
                ->icon(Heroicon::OutlinedArrowPath)
                ->requiresConfirmation()
                ->modalDescription('Every public page is checked in every language, as Google sees it. This runs in the background and takes a few minutes; refresh this page to see the results.')
                ->action(function () {
                    Setting::set('seo_full_analysis_started_at', now()->toIso8601String());

                    app()->terminating(function () {
                        ignore_user_abort(true);
                        @set_time_limit(0);
                        app(SeoAuditor::class)->auditAll();
                        Setting::set('seo_full_analysis_finished_at', now()->toIso8601String());
                    });

                    Notification::make()
                        ->title('Analysing '.SeoTarget::all()->count().' pages in '.count(Locales::all()).' languages')
                        ->body('Refresh this page in a few minutes to see the new scores.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(SeoReport::query())
            ->defaultSort('seo_score')
            ->columns([
                TextColumn::make('label')
                    ->label('Page')
                    ->searchable(['label', 'url', 'title'])
                    ->description(fn (SeoReport $record): string => $record->page_type ?? '')
                    ->url(fn (SeoReport $record): ?string => SeoTarget::fromKey($record->page_key)?->editUrl())
                    ->wrap(),
                TextColumn::make('locale')
                    ->label('Lang')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                TextColumn::make('seo_score')
                    ->label('SEO')
                    ->badge()
                    ->placeholder('—')
                    ->color(fn (?int $state): string => SeoReport::color($state))
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('readability_score')
                    ->label('Readability')
                    ->badge()
                    ->placeholder('—')
                    ->color(fn (?int $state): string => SeoReport::color($state))
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('focus_keyphrase')
                    ->label('Keyphrase')
                    ->placeholder('Not set')
                    ->limit(30)
                    ->searchable(),
                TextColumn::make('issues')
                    ->label('To fix')
                    ->state(fn (SeoReport $record): ?string => $record->isReachable()
                        ? collect($record->problems('seo'))->merge($record->problems('readability'))->where('status', SeoReport::BAD)->pluck('label')->take(3)->implode(' · ') ?: null
                        : 'Page answered HTTP '.$record->status_code)
                    ->placeholder('Nothing serious')
                    ->color('danger')
                    ->wrap()
                    ->size('sm'),
                TextColumn::make('word_count')
                    ->label('Words')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('analyzed_at')
                    ->label('Analysed')
                    ->since()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('locale')
                    ->label('Language')
                    ->options(array_map(fn (array $locale) => $locale['name'], Locales::all()))
                    ->default(Locales::default()),
                SelectFilter::make('page_type')
                    ->label('Type')
                    ->options(fn (): array => SeoReport::query()->distinct()->orderBy('page_type')->pluck('page_type', 'page_type')->filter()->all()),
                SelectFilter::make('band')
                    ->label('SEO score')
                    ->options([
                        SeoReport::GOOD => 'Good (71–100)',
                        SeoReport::OK => 'Needs improvement (41–70)',
                        SeoReport::BAD => 'Poor (0–40)',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        SeoReport::GOOD => $query->where('seo_score', '>', 70),
                        SeoReport::OK => $query->whereBetween('seo_score', [41, 70]),
                        SeoReport::BAD => $query->where('seo_score', '<=', 40),
                        default => $query,
                    }),
                SelectFilter::make('issue')
                    ->label('Problem')
                    ->options(static::ISSUES)
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->withIssue($data['value'])
                        : $query),
            ])
            ->recordActions([
                Action::make('analyse')
                    ->label('Analyse')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->action(function (SeoReport $record) {
                        $target = SeoTarget::fromKey($record->page_key);

                        if (! $target) {
                            $record->delete();

                            return;
                        }

                        $report = app(SeoAuditor::class)->audit($target, [$record->locale])->first();

                        Notification::make()
                            ->title($report ? "SEO {$report->seo_score} · Readability ".($report->readability_score ?? '–') : 'Page is no longer published')
                            ->success()
                            ->send();
                    }),
                Action::make('open')
                    ->label('View')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (SeoReport $record): string => $record->url, shouldOpenInNewTab: true),
            ])
            ->emptyStateHeading('No pages analysed yet')
            ->emptyStateDescription('Press "Analyse all pages" to check every page as Google sees it.');
    }

    /**
     * Headline numbers for one language.
     *
     * @return array{pages: int, analysed: int, seo: int|null, readability: int|null, bands: array<string, int>, issues: array<string, int>, unreachable: int}
     */
    public function getStats(string $locale): array
    {
        $reports = SeoReport::query()->where('locale', $locale)->get();
        $reachable = $reports->filter->isReachable();

        $issues = [];

        foreach (array_keys(static::ISSUES) as $id) {
            $issues[$id] = $reachable->filter(fn (SeoReport $report) => str_contains((string) $report->issues, ",{$id},"))->count();
        }

        return [
            'pages' => SeoTarget::all()->count(),
            'analysed' => $reachable->count(),
            'seo' => $reachable->whereNotNull('seo_score')->avg('seo_score') !== null ? (int) round($reachable->whereNotNull('seo_score')->avg('seo_score')) : null,
            'readability' => $reachable->whereNotNull('readability_score')->avg('readability_score') !== null ? (int) round($reachable->whereNotNull('readability_score')->avg('readability_score')) : null,
            'bands' => [
                SeoReport::GOOD => $reachable->filter(fn (SeoReport $report) => SeoReport::band($report->seo_score) === SeoReport::GOOD)->count(),
                SeoReport::OK => $reachable->filter(fn (SeoReport $report) => SeoReport::band($report->seo_score) === SeoReport::OK)->count(),
                SeoReport::BAD => $reachable->filter(fn (SeoReport $report) => SeoReport::band($report->seo_score) === SeoReport::BAD)->count(),
            ],
            'issues' => array_filter($issues),
            'unreachable' => $reports->count() - $reachable->count(),
        ];
    }

    /**
     * Pages sharing the same title or meta description in a language (each page should
     * have its own).
     *
     * @return array<string, Collection<int, Collection<int, SeoReport>>>
     */
    public function getDuplicates(string $locale): array
    {
        $reports = SeoReport::query()->where('locale', $locale)->where('status_code', 200)->get();

        $duplicates = fn (string $field) => $reports
            ->filter(fn (SeoReport $report) => filled($report->{$field}))
            ->groupBy(fn (SeoReport $report) => mb_strtolower(trim($report->{$field})))
            ->filter(fn (Collection $group) => $group->count() > 1)
            ->values();

        return ['title' => $duplicates('title'), 'meta_description' => $duplicates('meta_description')];
    }

    public function getLastFullAnalysis(): ?string
    {
        $finished = Setting::get('seo_full_analysis_finished_at');
        $started = Setting::get('seo_full_analysis_started_at');

        if ($started && (! $finished || $finished < $started)) {
            return 'Running since '.Carbon::parse($started)->diffForHumans().'…';
        }

        return $finished ? 'Last full analysis '.Carbon::parse($finished)->diffForHumans() : null;
    }

    /**
     * @return array<string, string>
     */
    public function getLocaleNames(): array
    {
        return array_map(fn (array $locale) => $locale['name'], Locales::all());
    }

    public function getActiveLocale(): string
    {
        $locale = $this->tableFilters['locale']['value'] ?? null;

        return array_key_exists((string) $locale, Locales::all()) ? $locale : Locales::default();
    }
}

<?php

namespace App\Filament\Support;

use App\Models\SeoReport;
use App\Support\Locales;
use App\Support\Seo\SeoAuditor;
use App\Support\Seo\SeoTarget;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * The SEO panel of every page-like record (tours, destinations, lodges, posts, pages,
 * mountains, routes): focus keyphrase, title and description with a Google preview,
 * share image, canonical and noindex, and the saved analysis of the published page in
 * the language being edited.
 */
class SeoSchema
{
    public static function section(): Section
    {
        return Section::make('SEO')
            ->key('seo')
            ->description(fn (?Model $record, $livewire): string => static::summary($record, static::locale($livewire)))
            ->collapsible()
            ->afterHeader([
                Action::make('analyseSeo')
                    ->label('Analyse now')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->size('sm')
                    ->visible(fn (?Model $record): bool => (bool) $record?->exists)
                    ->action(function (Model $record, $livewire) {
                        $locale = static::locale($livewire);
                        $report = app(SeoAuditor::class)->audit(SeoTarget::forModel($record->fresh()), [$locale])->first();

                        $notification = Notification::make()->title($report
                            ? "Analysed: SEO {$report->seo_score} · Readability ".($report->readability_score ?? '–')
                            : 'This page is not published, so it cannot be analysed.');

                        ($report ? $notification->success() : $notification->warning())->send();
                    }),
            ])
            ->components([
                TextInput::make('focus_keyphrase')
                    ->label('Focus keyphrase')
                    ->maxLength(100)
                    ->helperText('The search phrase this page should rank for, in the language you are editing (e.g. "Serengeti safari"). It is looked for in the title, description, address, first paragraph, headings, image alt text and text.')
                    ->columnSpanFull(),
                TextInput::make('meta_title')
                    ->label('SEO title')
                    ->maxLength(70)
                    ->live(onBlur: true)
                    ->helperText('Falls back to the name/title. "| Serengeti Kingdom Adventures" is added while it fits; Google shows about 600px (≈ 55–60 characters).'),
                Textarea::make('meta_description')
                    ->label('Meta description')
                    ->maxLength(500)
                    ->rows(3)
                    ->live(onBlur: true)
                    ->helperText('120–156 characters is ideal. Include the keyphrase and a reason to click.'),
                View::make('filament.seo.snippet')
                    ->viewData(fn (Get $get, ?Model $record, $livewire): array => [
                        'title' => $get('meta_title') ?: static::fallbackTitle($record),
                        'description' => $get('meta_description') ?: $record?->seoDescription(),
                        'url' => $record?->exists ? SeoTarget::forModel($record)->url(static::locale($livewire)) : url('/'),
                    ])
                    ->columnSpanFull(),
                MediaField::make('og_image', 'Share image', heading: 'Share image (Facebook, WhatsApp, LinkedIn, X), cropped to 1200×630. Without one, the main photo is used.'),
                TextInput::make('canonical_url')
                    ->label('Canonical URL')
                    ->url()
                    ->helperText('Only if this content is better found at another address. Leave blank normally.'),
                Toggle::make('noindex')
                    ->label('Hide from search engines (noindex)')
                    ->helperText('Also removes the page from the sitemap.')
                    ->default(false),
                View::make('filament.seo.report')
                    ->viewData(fn (?Model $record, $livewire): array => [
                        'report' => $record?->exists ? static::report($record, static::locale($livewire)) : null,
                        'localeName' => Locales::all()[static::locale($livewire)]['name'] ?? 'English',
                    ])
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public static function locale(mixed $livewire): string
    {
        $locale = is_object($livewire) && property_exists($livewire, 'activeLocale') ? $livewire->activeLocale : null;

        return array_key_exists((string) $locale, Locales::all()) ? $locale : Locales::default();
    }

    public static function report(Model $record, string $locale): ?SeoReport
    {
        return SeoReport::query()->where('page_key', SeoTarget::forModel($record)->key)->where('locale', $locale)->first();
    }

    protected static function summary(?Model $record, string $locale): string
    {
        $report = $record?->exists ? static::report($record, $locale) : null;

        if (! $report || ! $report->isReachable()) {
            return 'How this page appears in Google and on social networks.';
        }

        return 'SEO '.($report->seo_score ?? '–').'/100 · Readability '.($report->readability_score ?? '–').'/100 ('.(Locales::all()[$locale]['name'] ?? $locale).')';
    }

    protected static function fallbackTitle(?Model $record): string
    {
        return (string) ($record?->name ?? $record?->title ?? config('app.name'));
    }
}

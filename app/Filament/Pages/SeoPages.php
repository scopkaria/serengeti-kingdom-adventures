<?php

namespace App\Filament\Pages;

use App\Models\SeoReport;
use App\Models\Setting;
use App\Support\Locales;
use App\Support\Seo\SeoAuditor;
use App\Support\Seo\SeoTarget;
use App\Support\Seo\StaticPages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * SEO of the pages that are not records: homepage, listing pages, Mountains and Plan Your
 * Safari (see App\Support\Seo\StaticPages), in each language.
 */
class SeoPages extends Page
{
    protected string $view = 'filament.pages.seo-pages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    protected static string|\UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'Main Pages SEO';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Main Pages SEO';

    #[Url]
    public string $key = 'home';

    public string $activeLocale = 'en';

    public ?array $data = [];

    public Setting $brandingSetting;

    public function mount(): void
    {
        if (! StaticPages::exists($this->key)) {
            $this->key = 'home';
        }

        $this->activeLocale = Locales::default();
        $this->brandingSetting = Setting::branding();
        $this->fillForm();
    }

    public function switchPage(string $key): void
    {
        abort_unless(StaticPages::exists($key), 404);

        $this->key = $key;
        $this->fillForm();
    }

    public function switchLocale(string $locale): void
    {
        abort_unless(array_key_exists($locale, Locales::all()), 404);

        $this->activeLocale = $locale;
        $this->fillForm();
    }

    /**
     * @return array<string, string>
     */
    public function getPages(): array
    {
        return array_map(fn (array $page) => $page['label'], StaticPages::PAGES);
    }

    /**
     * @return array<string, string>
     */
    public function getLocales(): array
    {
        return array_map(fn (array $locale) => $locale['name'], Locales::all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->record($this->brandingSetting)
            ->components([
                Section::make(fn (): string => StaticPages::PAGES[$this->key]['label'].' — '.$this->getLocales()[$this->activeLocale])
                    ->description(fn (): string => 'Address: '.SeoTarget::forStatic($this->key)->url($this->activeLocale))
                    ->afterHeader([
                        Action::make('analyseSeo')
                            ->label('Analyse now')
                            ->icon(Heroicon::OutlinedArrowPath)
                            ->color('gray')
                            ->size('sm')
                            ->action(function () {
                                $report = app(SeoAuditor::class)->audit(SeoTarget::forStatic($this->key), [$this->activeLocale])->first();

                                Notification::make()
                                    ->title("Analysed: SEO {$report->seo_score} · Readability ".($report->readability_score ?? '–'))
                                    ->success()
                                    ->send();
                            }),
                    ])
                    ->columns(2)
                    ->components([
                        TextInput::make('focus')
                            ->label('Focus keyphrase')
                            ->maxLength(100)
                            ->helperText('The search phrase this page should rank for, in this language.')
                            ->columnSpanFull(),
                        TextInput::make('title')
                            ->label('SEO title')
                            ->maxLength(70)
                            ->live(onBlur: true)
                            ->required(fn (): bool => $this->activeLocale === Locales::default())
                            ->helperText(fn (): string => $this->activeLocale === Locales::default() ? 'Google shows about 600px (≈ 55–60 characters).' : 'Leave blank to use the translation of the English title.'),
                        Textarea::make('description')
                            ->label('Meta description')
                            ->rows(3)
                            ->maxLength(320)
                            ->live(onBlur: true)
                            ->helperText('120–156 characters is ideal.'),
                        View::make('filament.seo.snippet')
                            ->viewData(fn (Get $get): array => [
                                'title' => $get('title') ?: StaticPages::title($this->key),
                                'description' => $get('description') ?: StaticPages::description($this->key),
                                'url' => SeoTarget::forStatic($this->key)->url($this->activeLocale),
                            ])
                            ->columnSpanFull(),
                        Textarea::make('keywords')
                            ->label('Meta keywords')
                            ->rows(2)
                            ->visible(fn (): bool => $this->key === 'home')
                            ->helperText('Comma-separated. Google ignores this tag; some directories still read it.')
                            ->columnSpanFull(),
                        View::make('filament.forms.media-field')
                            ->viewData(fn (): array => [
                                'record' => $this->brandingSetting,
                                'collection' => "{$this->key}_og",
                                'label' => 'Share image',
                                'multiple' => false,
                                'heading' => 'Share image (Facebook, WhatsApp, LinkedIn, X), cropped to 1200×630. Without one, the page photo or the default share image is used.',
                            ])
                            ->columnSpanFull(),
                        Toggle::make('noindex')
                            ->label('Hide this page from search engines (noindex)')
                            ->helperText('Applies to every language and removes the page from the sitemap.')
                            ->columnSpanFull(),
                        View::make('filament.seo.report')
                            ->viewData(fn (): array => [
                                'report' => SeoReport::query()->where('page_key', $this->key)->where('locale', $this->activeLocale)->first(),
                                'localeName' => $this->getLocales()[$this->activeLocale],
                            ])
                            ->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (['title', 'description', 'focus', 'keywords'] as $field) {
            if ($field === 'keywords' && $this->key !== 'home') {
                continue;
            }

            $value = filled($state[$field] ?? null) ? trim((string) $state[$field]) : null;
            Setting::set(Setting::localeKey("{$this->key}_seo_{$field}", $this->activeLocale), $value);
        }

        Setting::set("{$this->key}_seo_noindex", ! empty($state['noindex']) ? '1' : '0');

        Notification::make()
            ->title(StaticPages::PAGES[$this->key]['label'].' SEO saved ('.$this->getLocales()[$this->activeLocale].'). It is being re-analysed.')
            ->success()
            ->send();
    }

    protected function fillForm(): void
    {
        $isMainLanguage = $this->activeLocale === Locales::default();
        $value = fn (string $field) => Setting::get(Setting::localeKey("{$this->key}_seo_{$field}", $this->activeLocale));

        $this->form->fill([
            'title' => $value('title') ?? ($isMainLanguage ? (StaticPages::defaults()["{$this->key}_seo_title"] ?? null) : null),
            'description' => $value('description') ?? ($isMainLanguage ? (StaticPages::defaults()["{$this->key}_seo_description"] ?? null) : null),
            'focus' => $value('focus'),
            'keywords' => $this->key === 'home' ? ($value('keywords') ?? ($isMainLanguage ? ManageHomepage::defaults()['home_seo_keywords'] : null)) : null,
            'noindex' => StaticPages::isNoindex($this->key),
        ]);
    }
}

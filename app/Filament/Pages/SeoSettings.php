<?php

namespace App\Filament\Pages;

use App\Filament\Support\MediaField;
use App\Models\Setting;
use App\Support\Locales;
use App\Support\Seo\StaticPages;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Site-wide SEO and tracking: the default share image, search-console verification,
 * analytics and advertising tags, and the cookie consent banner.
 */
class SeoSettings extends Page
{
    public const DEFAULT_CONSENT_MESSAGE = 'We use essential cookies to make this site work. With your consent we also use analytics cookies to see how the site is used, and marketing cookies to measure our advertising. You can change your choice at any time.';

    protected string $view = 'filament.pages.seo-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|\UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'SEO & Tracking';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'SEO & Tracking Settings';

    public ?array $data = [];

    public Setting $brandingSetting;

    /**
     * @var array<int, string>
     */
    protected const KEYS = ['google_site_verification', 'bing_site_verification', 'ga4_measurement_id', 'gtm_container_id', 'meta_pixel_id', 'consent_enabled'];

    public function mount(): void
    {
        $this->brandingSetting = Setting::branding();

        $values = [];

        foreach (static::KEYS as $key) {
            $values[$key] = Setting::get($key);
        }

        $values['consent_enabled'] = filter_var($values['consent_enabled'] ?? true, FILTER_VALIDATE_BOOL);

        foreach (array_keys(Locales::all()) as $locale) {
            $values["consent_message_{$locale}"] = Setting::get(Setting::localeKey('consent_message', $locale));
        }

        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $messages = [];

        foreach (Locales::all() as $locale => $details) {
            $messages[] = Textarea::make("consent_message_{$locale}")
                ->label("Banner text ({$details['name']})")
                ->rows(3)
                ->maxLength(600)
                ->placeholder($locale === Locales::default() ? static::DEFAULT_CONSENT_MESSAGE : 'Leave blank to use the translation of the English text.');
        }

        return $schema
            ->record($this->brandingSetting)
            ->components([
                Section::make('Default share image')
                    ->description('Used on social networks for any page without its own share image or photo. 1200×630 works best; it is cropped to that size.')
                    ->components([
                        MediaField::make(StaticPages::DEFAULT_OG_COLLECTION, 'Default share image'),
                    ]),
                Section::make('Search engine verification')
                    ->description('Proves to Google and Bing that you own the site, so you can use Google Search Console and Bing Webmaster Tools. Paste only the code from the meta tag they give you (the content="…" value).')
                    ->columns(2)
                    ->components([
                        TextInput::make('google_site_verification')->label('Google Search Console code')->maxLength(100),
                        TextInput::make('bing_site_verification')->label('Bing Webmaster Tools code')->maxLength(100),
                    ]),
                Section::make('Analytics & advertising')
                    ->description('Tags are loaded only for visitors who accept them in the cookie banner (Google Consent Mode v2).')
                    ->columns(3)
                    ->components([
                        TextInput::make('ga4_measurement_id')->label('Google Analytics 4 ID')->placeholder('G-XXXXXXXXXX')->regex('/^G-[A-Z0-9]+$/i')->maxLength(30),
                        TextInput::make('gtm_container_id')->label('Google Tag Manager ID')->placeholder('GTM-XXXXXXX')->regex('/^GTM-[A-Z0-9]+$/i')->maxLength(30),
                        TextInput::make('meta_pixel_id')->label('Meta (Facebook) Pixel ID')->placeholder('123456789012345')->regex('/^\d{6,20}$/')->maxLength(30),
                    ]),
                Section::make('Cookie consent banner')
                    ->description('Shown to every new visitor until they accept, reject or choose. The choice is remembered for 6 months; "Cookie settings" in the footer reopens it.')
                    ->components([
                        Toggle::make('consent_enabled')->label('Show the cookie banner'),
                        ...$messages,
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (static::KEYS as $key) {
            $value = $state[$key] ?? null;
            Setting::set($key, is_bool($value) ? ($value ? '1' : '0') : (filled($value) ? trim((string) $value) : null));
        }

        foreach (array_keys(Locales::all()) as $locale) {
            Setting::set(Setting::localeKey('consent_message', $locale), filled($state["consent_message_{$locale}"] ?? null) ? trim($state["consent_message_{$locale}"]) : null);
        }

        $this->form->saveRelationships();

        Notification::make()->title('SEO & tracking settings saved')->success()->send();
    }
}

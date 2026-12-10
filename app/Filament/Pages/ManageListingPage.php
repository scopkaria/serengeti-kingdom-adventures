<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\EditsLocalizedSettings;
use App\Filament\Support\MediaField;
use App\Models\Setting;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Shared admin screen for the photo hero and SEO tags of a public listing page
 * (Blog, Accommodation, Destinations, Tours). Each hero is identified by a key prefix:
 * its settings are "{prefix}_hero_eyebrow", "{prefix}_hero_heading", "{prefix}_hero_text",
 * "{prefix}_seo_title" and "{prefix}_seo_description", and its photo lives in the
 * branding setting's "{prefix}_hero" media collection.
 */
abstract class ManageListingPage extends Page
{
    use EditsLocalizedSettings;

    protected const FIELDS = ['hero_eyebrow', 'hero_heading', 'hero_text', 'body_heading', 'body', 'seo_title', 'seo_description'];

    protected string $view = 'filament.pages.manage-listing-page';

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    public ?array $data = [];

    public Setting $brandingSetting;

    /**
     * The heroes this screen manages, as key prefix => section label.
     *
     * @return array<string, string>
     */
    abstract protected static function heroes(): array;

    /**
     * The saved value of a setting in the visitor's language, falling back to its default copy.
     */
    public static function copy(string $key): ?string
    {
        return Setting::translated($key, static::defaults()[$key] ?? null);
    }

    protected function localizedSettingKeys(): array
    {
        $keys = [];

        foreach (array_keys(static::heroes()) as $prefix) {
            foreach (static::FIELDS as $field) {
                $keys[] = "{$prefix}_{$field}";
            }
        }

        return $keys;
    }

    public function mount(): void
    {
        $this->brandingSetting = Setting::branding();
        $this->fillLocalizedSettings();
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        foreach (static::heroes() as $prefix => $label) {
            $sections[] = Section::make("{$label}: Hero")
                ->description('The photo banner at the top of the page. Without a photo, a relevant photo from the site is used.')
                ->components([
                    MediaField::make("{$prefix}_hero", 'Hero Photo'),
                    TextInput::make("{$prefix}_hero_eyebrow")->label('Eyebrow text'),
                    TextInput::make("{$prefix}_hero_heading")->label('Heading')->required(fn (): bool => $this->activeLocale === 'en'),
                    Textarea::make("{$prefix}_hero_text")->label('Description')->rows(4),
                ]);

            $sections[] = Section::make("{$label}: About this page")
                ->description('Text shown below the list on the page. Write naturally for travellers; it also helps the page rank in Google.')
                ->collapsible()
                ->components([
                    TextInput::make("{$prefix}_body_heading")->label('Heading'),
                    RichEditor::make("{$prefix}_body")->label('Text')
                        ->toolbarButtons(['bold', 'italic', 'link', 'h3', 'bulletList', 'orderedList']),
                ]);

            $sections[] = Section::make("{$label}: SEO")
                ->description('Controls the page <title> and meta description tags.')
                ->collapsible()
                ->components([
                    TextInput::make("{$prefix}_seo_title")->label('Meta title')->maxLength(60),
                    Textarea::make("{$prefix}_seo_description")->label('Meta description')->rows(2)->maxLength(160),
                ]);
        }

        return $schema
            ->record($this->brandingSetting)
            ->components($sections)
            ->statePath('data');
    }

    public function save(): void
    {
        $this->saveLocalizedSettings($this->form->getState());

        $this->form->saveRelationships();

        Notification::make()
            ->title(static::getTitle().' saved ('.$this->getLocales()[$this->activeLocale].')')
            ->success()
            ->send();
    }
}

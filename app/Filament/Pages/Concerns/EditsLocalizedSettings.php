<?php

namespace App\Filament\Pages\Concerns;

use App\Models\Setting;

/**
 * Lets a settings screen edit its text in each site language. The main language (English)
 * is stored under the plain key; other languages under "{key}@{locale}" and fall back to
 * English on the site while empty.
 */
trait EditsLocalizedSettings
{
    public string $activeLocale = 'en';

    /**
     * Setting keys this screen edits.
     *
     * @return array<int, string>
     */
    abstract protected function localizedSettingKeys(): array;

    /**
     * @return array<string, string>
     */
    abstract public static function defaults(): array;

    /**
     * @return array<string, string> code => native name
     */
    public function getLocales(): array
    {
        return array_map(fn (array $locale) => $locale['name'], config('localization.locales'));
    }

    public function switchLocale(string $locale): void
    {
        abort_unless(array_key_exists($locale, config('localization.locales')), 404);

        $this->activeLocale = $locale;
        $this->fillLocalizedSettings();
    }

    protected function fillLocalizedSettings(): void
    {
        $isMainLanguage = Setting::localeKey('x', $this->activeLocale) === 'x';
        $values = [];

        foreach ($this->localizedSettingKeys() as $key) {
            $value = $isMainLanguage
                ? Setting::get($key, static::defaults()[$key] ?? null)
                : Setting::get(Setting::localeKey($key, $this->activeLocale));

            // Show "Dec – Mar", not "Dec &ndash; Mar", in the form.
            $values[$key] = is_string($value) ? html_entity_decode($value, ENT_QUOTES | ENT_HTML5) : $value;
        }

        // Settings that are the same in every language (e.g. show/hide switches).
        if (method_exists($this, 'sharedSettingValues')) {
            $values += $this->sharedSettingValues();
        }

        $this->form->fill($values);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    protected function saveLocalizedSettings(array $state): void
    {
        foreach ($this->localizedSettingKeys() as $key) {
            if (array_key_exists($key, $state)) {
                Setting::set(Setting::localeKey($key, $this->activeLocale), $state[$key]);
            }
        }
    }
}

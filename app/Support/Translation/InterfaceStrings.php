<?php

namespace App\Support\Translation;

use App\Models\Setting;
use App\Support\Locales;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

/**
 * The site's fixed interface text (menus, buttons, headings, form labels and the
 * hand-built pages): every string passed to the __() helper in the public templates. English is
 * the text itself; other languages are stored in lang/{locale}.json, which Laravel loads
 * automatically.
 */
class InterfaceStrings
{
    /**
     * Template folders that are not part of the public site.
     */
    protected const EXCLUDED = ['filament', 'emails', 'seo'];

    /**
     * Every translatable interface string found in the public templates.
     *
     * @return array<int, string>
     */
    public static function keys(): array
    {
        $keys = [];
        $templates = Finder::create()->files()->in(resource_path('views'))->name('*.blade.php')->exclude(static::EXCLUDED);
        $code = Finder::create()->files()->in([app_path('Support'), app_path('Http')])->name('*.php');

        foreach ([...$templates, ...$code] as $file) {
            preg_match_all("/__\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/s", $file->getContents(), $matches);

            foreach ($matches[1] as $literal) {
                $keys[stripslashes($literal)] = true;
            }
        }

        $keys = array_keys($keys);
        sort($keys, SORT_NATURAL | SORT_FLAG_CASE);

        return $keys;
    }

    /**
     * @return array<string, string> English text => translation
     */
    public static function translations(string $locale): array
    {
        $path = static::path($locale);

        if (! File::exists($path)) {
            return [];
        }

        return array_filter((array) json_decode(File::get($path), true), 'is_string');
    }

    /**
     * Merge translations into the language file (empty values remove a translation).
     *
     * @param  array<string, string|null>  $translations
     */
    public static function save(string $locale, array $translations): void
    {
        $all = static::translations($locale);

        foreach ($translations as $key => $value) {
            if (blank($value)) {
                unset($all[$key]);
            } else {
                $all[$key] = $value;
            }
        }

        ksort($all, SORT_NATURAL | SORT_FLAG_CASE);

        File::ensureDirectoryExists(dirname(static::path($locale)));
        File::put(static::path($locale), json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
    }

    /**
     * Interface strings that have no translation yet in $locale.
     *
     * @return array<int, string>
     */
    public static function missing(string $locale): array
    {
        return array_values(array_diff(static::keys(), array_keys(static::translations($locale) + static::overrides($locale))));
    }

    /**
     * Edits made in the admin (Content → Interface Text). They are stored in the database,
     * not the language files, so deployments never conflict with them.
     *
     * @return array<string, string> English text => edited text
     */
    public static function overrides(string $locale): array
    {
        return array_filter((array) json_decode((string) Setting::get(static::overrideKey($locale)), true), 'is_string');
    }

    /**
     * @param  array<string, string|null>  $edits  English text => edited text (empty restores the default)
     */
    public static function saveOverrides(string $locale, array $edits): void
    {
        $overrides = static::overrides($locale);
        $defaults = static::translations($locale);

        foreach ($edits as $key => $value) {
            $value = trim((string) $value);
            $default = $defaults[$key] ?? ($locale === Locales::default() ? $key : null);

            if ($value === '' || $value === $default) {
                unset($overrides[$key]);
            } else {
                $overrides[$key] = $value;
            }
        }

        Setting::set(static::overrideKey($locale), json_encode($overrides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Layer the admin edits over the language file for this request.
     */
    public static function apply(string $locale): void
    {
        $overrides = static::overrides($locale);
        $previous = static::$applied[$locale] ?? [];

        if ($overrides === [] && $previous === []) {
            return;
        }

        // In long-lived processes the translator outlives a request: put back the file text
        // for edits that were applied earlier but have since been restored.
        $file = static::translations($locale);
        $lines = [];

        foreach (array_diff($previous, array_keys($overrides)) as $key) {
            $lines[$key] = $file[$key] ?? $key;
        }

        $lines = $overrides + $lines;

        $translator = app('translator');
        $translator->load('*', '*', $locale);
        $translator->addLines(array_combine(array_map(fn (string $key): string => "*.{$key}", array_keys($lines)), $lines), $locale);

        static::$applied[$locale] = array_keys($overrides);
    }

    /**
     * Keys of the overrides applied to the translator so far, per locale.
     *
     * @var array<string, array<int, string>>
     */
    protected static array $applied = [];

    protected static function overrideKey(string $locale): string
    {
        return "interface_text@{$locale}";
    }

    public static function path(string $locale): string
    {
        return lang_path("{$locale}.json");
    }
}

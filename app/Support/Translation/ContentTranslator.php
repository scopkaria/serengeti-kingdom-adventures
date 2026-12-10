<?php

namespace App\Support\Translation;

use App\Models\Setting;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;

/**
 * Translates a model's translatable fields (and the site's text settings) from the main
 * language into another, preserving structure: nested lists such as itineraries and FAQs
 * come back with exactly the same shape, only the text translated.
 */
class ContentTranslator
{
    /**
     * Rough per-request size limit, in characters of English text, so every request stays
     * well inside the API's response limit and typical web-server timeouts.
     */
    protected const CHUNK_CHARACTERS = 9000;

    protected const CHUNK_STRINGS = 40;

    /**
     * Keys inside structured fields whose values are data, not prose.
     */
    protected const UNTRANSLATED_KEYS = ['day', 'altitude', 'distance', 'hours'];

    public function __construct(protected Translator $translator) {}

    /**
     * Translate the model's missing fields into $locale and save it.
     *
     * @return int number of fields translated
     */
    public function translateModel(Model $model, string $locale, bool $force = false): int
    {
        $source = Locales::default();
        $fields = [];

        foreach ($model->getTranslatableAttributes() as $attribute) {
            $english = $model->getTranslation($attribute, $source, false);

            if (blank($english)) {
                continue;
            }

            if (! $force && filled($model->getTranslation($attribute, $locale, false))) {
                continue;
            }

            $fields[$attribute] = $english;
        }

        if ($fields === []) {
            return 0;
        }

        foreach ($this->translateStructure($fields, $locale) as $attribute => $translation) {
            $model->setTranslation($attribute, $locale, $translation);
        }

        $model->save();

        return count($fields);
    }

    /**
     * Translate text settings (homepage copy, listing-page heroes…) into $locale.
     *
     * @param  array<string, string|null>  $defaults  setting key => default English copy
     * @return int number of settings translated
     */
    public function translateSettings(array $defaults, string $locale, bool $force = false): int
    {
        $strings = [];

        foreach ($defaults as $key => $default) {
            $english = Setting::get($key, $default);

            if (blank($english) || (! $force && filled(Setting::get(Setting::localeKey($key, $locale))))) {
                continue;
            }

            $strings[$key] = $english;
        }

        foreach ($this->translateStructure($strings, $locale) as $key => $translation) {
            Setting::set(Setting::localeKey($key, $locale), $translation);
        }

        return count($strings);
    }

    /**
     * @param  array<string, mixed>  $structure
     * @return array<string, mixed> same shape, text translated
     */
    public function translateStructure(array $structure, string $locale): array
    {
        $strings = [];
        $this->collect($structure, [], $strings);

        // Split very long HTML into block-sized parts so no single request is too large.
        $parts = [];

        foreach ($strings as $path => $text) {
            foreach ($this->splitLongText($text) as $index => $part) {
                $parts["{$path}\u{1F}{$index}"] = $part;
            }
        }

        $translatedParts = [];

        foreach ($this->chunk($parts) as $chunk) {
            // Short, API-safe keys for the request; mapped back afterwards.
            $keys = array_keys($chunk);
            $request = [];

            foreach (array_values($chunk) as $position => $text) {
                $request["s{$position}"] = $text;
            }

            $response = $this->translator->translate($request, $locale);

            foreach ($keys as $position => $key) {
                $translatedParts[$key] = $response["s{$position}"] ?? $chunk[$key];
            }
        }

        $translated = [];

        foreach ($translatedParts as $key => $text) {
            [$path] = explode("\u{1F}", $key);
            $translated[$path] = ($translated[$path] ?? '').$text;
        }

        return $this->rebuild($structure, [], $translated);
    }

    /**
     * @param  array<int, string>  $path
     * @param  array<string, string>  $strings
     */
    protected function collect(mixed $value, array $path, array &$strings): void
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $this->collect($item, [...$path, (string) $key], $strings);
            }

            return;
        }

        if ($this->isTranslatable($value, (string) end($path))) {
            $strings[implode("\u{1E}", $path)] = $value;
        }
    }

    /**
     * @param  array<int, string>  $path
     * @param  array<string, string>  $translated
     */
    protected function rebuild(mixed $value, array $path, array $translated): mixed
    {
        if (is_array($value)) {
            $result = [];

            foreach ($value as $key => $item) {
                $result[$key] = $this->rebuild($item, [...$path, (string) $key], $translated);
            }

            return $result;
        }

        return $translated[implode("\u{1E}", $path)] ?? $value;
    }

    protected function isTranslatable(mixed $value, string $key): bool
    {
        return is_string($value)
            && trim($value) !== ''
            && ! in_array($key, static::UNTRANSLATED_KEYS, true)
            && preg_match('/\p{L}/u', strip_tags($value)) === 1;
    }

    /**
     * @return array<int, string>
     */
    protected function splitLongText(string $text): array
    {
        if (mb_strlen($text) <= static::CHUNK_CHARACTERS) {
            return [$text];
        }

        // Break after block-level closing tags, then pack blocks up to the size limit.
        $blocks = preg_split('#(?<=</p>|</h2>|</h3>|</h4>|</ul>|</ol>|</details>|</blockquote>|</table>|</figure>)#i', $text, -1, PREG_SPLIT_NO_EMPTY);
        $parts = [];
        $current = '';

        foreach ($blocks as $block) {
            if ($current !== '' && mb_strlen($current) + mb_strlen($block) > static::CHUNK_CHARACTERS) {
                $parts[] = $current;
                $current = '';
            }

            $current .= $block;
        }

        if ($current !== '') {
            $parts[] = $current;
        }

        return $parts;
    }

    /**
     * @param  array<string, string>  $strings
     * @return array<int, array<string, string>>
     */
    protected function chunk(array $strings): array
    {
        $chunks = [];
        $current = [];
        $size = 0;

        foreach ($strings as $key => $text) {
            $length = mb_strlen($text);

            if ($current !== [] && ($size + $length > static::CHUNK_CHARACTERS || count($current) >= static::CHUNK_STRINGS)) {
                $chunks[] = $current;
                $current = [];
                $size = 0;
            }

            $current[$key] = $text;
            $size += $length;
        }

        if ($current !== []) {
            $chunks[] = $current;
        }

        return $chunks;
    }
}

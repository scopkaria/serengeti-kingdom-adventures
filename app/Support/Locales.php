<?php

namespace App\Support;

/**
 * The site's languages and the address of the current page in each of them
 * (for the language switcher and hreflang tags).
 */
class Locales
{
    /**
     * @return array<string, array{name: string, og: string}>
     */
    public static function all(): array
    {
        return config('localization.locales');
    }

    public static function default(): string
    {
        return array_key_first(static::all());
    }

    /**
     * A link typed in the admin, in a language: a path on this site such as
     * "/destinations/southern-serengeti" gets the language prefix and becomes a full
     * address; links that already name a language, and other websites, are left alone.
     */
    public static function localizeUrl(?string $url, string $locale): ?string
    {
        if (blank($url) || ! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return $url;
        }

        $first = explode('/', trim(parse_url($url, PHP_URL_PATH) ?? '', '/'))[0];

        if (array_key_exists($first, static::all()) || in_array($first, config('localization.unprefixed'), true)) {
            return url($url);
        }

        return url('/'.$locale.rtrim($url, '/'));
    }

    /**
     * The current page's URL in every language, keyed by locale. Empty when the request is
     * not a language-prefixed page (e.g. a 404).
     *
     * @return array<string, string>
     */
    public static function alternates(): array
    {
        $route = request()->route();

        if (! $route || ! $route->getName() || ! str_starts_with($route->uri(), '{locale}')) {
            return [];
        }

        $urls = [];

        foreach (array_keys(static::all()) as $locale) {
            $urls[$locale] = route($route->getName(), array_merge($route->parameters(), ['locale' => $locale]));
        }

        return $urls;
    }
}

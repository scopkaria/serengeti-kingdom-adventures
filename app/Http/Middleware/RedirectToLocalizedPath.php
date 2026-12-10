<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permanently redirects old, un-prefixed public addresses (e.g. /tours/serengeti or the
 * site root) to the default language (/en/tours/serengeti), so existing links and
 * search rankings carry over to the multilingual URLs.
 */
class RedirectToLocalizedPath
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        $first = explode('/', $path)[0];

        $locales = array_keys(config('localization.locales'));

        if (in_array($first, $locales, true) || static::isUnprefixed($first)) {
            return $next($request);
        }

        $query = $request->getQueryString();

        return redirect('/'.$locales[0].($path === '' ? '' : '/'.$path).($query ? '?'.$query : ''), 301);
    }

    /**
     * Paths that never carry a language: the admin, assets and framework endpoints.
     * Livewire serves its script and update endpoint under a hashed prefix
     * ("livewire-bdca5d3a"), so anything starting with "livewire" is included.
     */
    public static function isUnprefixed(string $firstSegment): bool
    {
        return in_array($firstSegment, config('localization.unprefixed'), true)
            || str_starts_with($firstSegment, 'livewire');
    }

    /**
     * Adds the default language prefix to an old, un-prefixed path or URL.
     */
    public static function localize(string $url): string
    {
        $parts = parse_url($url);
        $path = '/'.ltrim($parts['path'] ?? '/', '/');
        $first = explode('/', trim($path, '/'))[0];
        $locales = array_keys(config('localization.locales'));

        if (in_array($first, $locales, true) || static::isUnprefixed($first)) {
            return $url;
        }

        $localized = '/'.$locales[0].rtrim($path, '/');

        return isset($parts['host'])
            ? ($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '').$localized.(isset($parts['query']) ? '?'.$parts['query'] : '')
            : $localized.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When a request changed site content (a tour, a page, a setting, a photo…), tells the
 * LiteSpeed page cache to drop its stored pages, so edits made in the admin show on the
 * site straight away. Other web servers ignore the header.
 */
class PurgePageCache
{
    protected static bool $contentChanged = false;

    public static function contentChanged(): void
    {
        static::$contentChanged = true;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (static::$contentChanged) {
            $response->headers->set('X-LiteSpeed-Purge', '*');
            static::$contentChanged = false;
        }

        return $response;
    }
}

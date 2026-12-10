<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET')) {
            return $next($request);
        }

        $map = Cache::rememberForever('redirects.map', fn () => Redirect::query()->pluck('to_path', 'from_path')
            ->mapWithKeys(fn ($to, $from) => [trim($from, '/') => $to])
            ->all());

        $path = trim($request->path(), '/');

        if (isset($map[$path])) {
            return redirect(RedirectToLocalizedPath::localize($map[$path]), 301);
        }

        return $next($request);
    }
}

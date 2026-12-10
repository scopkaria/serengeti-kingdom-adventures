<?php

namespace App\Http\Middleware;

use App\Support\Translation\InterfaceStrings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the {locale} route prefix (/en, /fr, /de, /es) to the app, and makes it the
 * default for route() so every generated link stays in the visitor's language.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        if (! array_key_exists((string) $locale, config('localization.locales'))) {
            abort(404);
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);
        InterfaceStrings::apply($locale);
        URL::defaults(['locale' => $locale]);

        // Route-model binding and controllers should not receive the locale as an argument.
        $request->route()->forgetParameter('locale');

        return $next($request);
    }
}

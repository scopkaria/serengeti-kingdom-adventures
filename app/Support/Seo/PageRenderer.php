<?php

namespace App\Support\Seo;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\URL;

/**
 * Renders a public page inside the application, as an anonymous visitor would get it,
 * without an HTTP round trip (which would hit the LiteSpeed page cache, and deadlock on a
 * single-threaded server). The page gets a throw-away session and no signed-in user, and
 * everything the sub-request changes (current request, language, link defaults, guards)
 * is put back afterwards, so it is safe to call in the middle of an admin request.
 */
class PageRenderer
{
    /**
     * @return array{status: int, html: string}
     */
    public function render(string $url): array
    {
        $app = app();
        $originalRequest = $app->bound('request') ? $app->make('request') : null;
        $originalLocale = $app->getLocale();
        $originalDefaults = URL::getDefaultParameters();
        $originalSessionDriver = config('session.driver');
        $originalAuth = $app->make('auth');

        // The page sees a fresh, signed-out auth manager and a throw-away session.
        config(['session.driver' => 'array']);
        $app->forgetInstance('auth');
        Facade::clearResolvedInstance('auth');

        try {
            $request = Request::create($url, 'GET', server: [
                'HTTP_ACCEPT' => 'text/html',
                'HTTP_USER_AGENT' => 'SerengetiKingdomSeoAudit/1.0',
            ]);

            $response = $app->make(Kernel::class)->handle($request);

            return ['status' => $response->getStatusCode(), 'html' => (string) $response->getContent()];
        } finally {
            config(['session.driver' => $originalSessionDriver]);
            $app->instance('auth', $originalAuth);
            Facade::clearResolvedInstance('auth');

            if ($originalRequest) {
                $app->instance('request', $originalRequest);
                Facade::clearResolvedInstance('request');
                URL::setRequest($originalRequest);
            }

            $app->setLocale($originalLocale);
            URL::defaults(['locale' => $originalDefaults['locale'] ?? $originalLocale]);
        }
    }
}

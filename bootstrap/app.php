<?php

use App\Http\Middleware\HandleRedirects;
use App\Http\Middleware\LockSite;
use App\Http\Middleware\PurgePageCache;
use App\Http\Middleware\RedirectToLocalizedPath;
use App\Http\Middleware\RememberAdminSignIn;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global (run before routing), so legacy and un-prefixed addresses redirect even
        // though no route matches them any more.
        $middleware->prepend([
            HandleRedirects::class,
            RedirectToLocalizedPath::class,
        ]);

        $middleware->append([PurgePageCache::class, SecurityHeaders::class]);

        // The super admin's site lock (after the session starts, so it knows who is signed in).
        $middleware->web(append: [LockSite::class]);

        // Read by JavaScript only: the admin-toolbar hint and the visitor's cookie choices.
        $middleware->encryptCookies(except: [
            RememberAdminSignIn::COOKIE,
            'es_consent',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

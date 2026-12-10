<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Leaves a harmless "an admin uses this browser" hint cookie (readable by JavaScript, it
 * carries no identity or permission), so the public site only asks for the admin toolbar
 * when it might be wanted instead of on every visitor's page view. The toolbar endpoint
 * still checks the real sign-in.
 */
class RememberAdminSignIn
{
    public const COOKIE = 'es_admin';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (auth('web')->check() && ! $request->cookies->has(self::COOKIE)) {
            Cookie::queue(Cookie::make(self::COOKIE, '1', 60 * 24 * 30, httpOnly: false, sameSite: 'lax'));
        }

        return $response;
    }
}

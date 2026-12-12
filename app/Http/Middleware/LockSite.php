<?php

namespace App\Http\Middleware;

use App\Support\SiteLock;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While the super admin has locked the site, everyone else gets the "temporarily
 * unavailable" page, on the public site and in the admin alike. The admin sign-in stays
 * open at /scopz-login so the super admin can get in and unlock it.
 */
class LockSite
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SiteLock::isLocked()) {
            return $next($request);
        }

        if ($request->user()?->is_super_admin !== true && ! $this->isSignInRequest($request)) {
            // Thrown, not returned: Livewire ignores a plain response from persistent
            // middleware, and this must also stop the admin's Livewire actions.
            throw new HttpResponseException($this->withoutPageCache(
                response()->view('site-locked', ['message' => SiteLock::message()], 503)->header('Retry-After', '3600')
            ));
        }

        return $this->withoutPageCache($next($request));
    }

    /**
     * Never let the page cache keep (and serve to visitors) what a locked site renders.
     */
    protected function withoutPageCache(Response $response): Response
    {
        $response->headers->set('X-LiteSpeed-Cache-Control', 'no-cache');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * The super admin sign-in, signing out, and Livewire's endpoint (the sign-in form's
     * requests; the admin's own are checked again by the panel's persistent middleware).
     */
    protected function isSignInRequest(Request $request): bool
    {
        return $request->routeIs('super-admin.login', 'filament.admin.auth.*') || $request->is('livewire*');
    }
}

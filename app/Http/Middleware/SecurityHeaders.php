<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Standard browser security headers on every response: no framing by other sites
 * (clickjacking), no MIME sniffing, a privacy-friendly referrer, powerful browser
 * features switched off, and HTTPS-only (HSTS) once the site is served over HTTPS.
 * The admin is also kept out of search engines.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $headers->set('X-Content-Type-Options', 'nosniff', false);
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()', false);

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }

        if ($request->is('admin', 'admin/*')) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow', false);
        }

        return $response;
    }
}

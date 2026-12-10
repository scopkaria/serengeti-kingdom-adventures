<?php

namespace App\Http\Middleware;

use App\Support\Altitude;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mountain and trekking pages: every height written in metres is shown in feet as well
 * (see App\Support\Altitude::annotate), so editors only ever write metres.
 */
class ShowAltitudesInFeet
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->isSuccessful() && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $html = (string) $response->getContent();
            $start = stripos($html, '<body');

            if ($start !== false) {
                $response->setContent(substr($html, 0, $start).Altitude::annotate(substr($html, $start)));
            }
        }

        return $response;
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\Distance;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every public page: each distance written in kilometres is shown in miles as well (see
 * App\Support\Distance::annotate), so editors only ever write kilometres.
 */
class ShowDistancesInMiles
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->isSuccessful() && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $html = (string) $response->getContent();
            $start = stripos($html, '<body');

            if ($start !== false) {
                $response->setContent(substr($html, 0, $start).Distance::annotate(substr($html, $start)));
            }
        }

        return $response;
    }
}

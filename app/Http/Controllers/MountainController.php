<?php

namespace App\Http\Controllers;

use App\Models\Mountain;
use App\Models\MountainRoute;
use Illuminate\View\View;

/**
 * Tanzania's mountains: the index of mountains, each mountain with its routes, and each
 * route with its map, altitude profile and day-by-day plan.
 */
class MountainController extends Controller
{
    public function index(): View
    {
        $mountains = Mountain::query()
            ->where('is_published', true)
            ->with(['media', 'publishedRoutes'])
            ->orderBy('sort_order')
            ->orderByDesc('elevation_m')
            ->get();

        return view('mountains.index', compact('mountains'));
    }

    public function show(Mountain $mountain): View
    {
        abort_unless($mountain->is_published, 404);

        $mountain->load(['media', 'publishedRoutes.media', 'publishedRoutes.tour']);

        $otherMountains = Mountain::query()
            ->where('is_published', true)
            ->whereKeyNot($mountain->getKey())
            ->with('media')
            ->orderBy('sort_order')
            ->get();

        return view('mountains.show', [
            'mountain' => $mountain,
            'routes' => $mountain->publishedRoutes,
            'otherMountains' => $otherMountains,
        ]);
    }

    public function route(Mountain $mountain, MountainRoute $route): View
    {
        abort_unless($mountain->is_published && $route->is_published, 404);

        $route->setRelation('mountain', $mountain);
        $route->load(['media', 'tour.media']);

        return view('mountains.route', [
            'mountain' => $mountain,
            'route' => $route,
            'tour' => $route->publishedTour(),
            'otherRoutes' => $mountain->publishedRoutes()->whereKeyNot($route->getKey())->with('media')->get(),
        ]);
    }
}

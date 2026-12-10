<?php

namespace App\Http\Controllers;

use App\Models\BikeRide;
use Illuminate\Contracts\View\View;

/**
 * The Cycling section: every guided bike ride (an add-on to any package) and each ride's page.
 */
class CyclingController extends Controller
{
    public function index(): View
    {
        return view('cycling.index', [
            'rides' => BikeRide::published()->load(['media', 'destinations']),
        ]);
    }

    public function show(BikeRide $bikeRide): View
    {
        abort_unless($bikeRide->is_published, 404);

        $bikeRide->load('destinations');

        return view('cycling.show', [
            'ride' => $bikeRide,
            'otherRides' => BikeRide::published()->reject(fn (BikeRide $other) => $other->is($bikeRide))->take(3),
        ]);
    }
}

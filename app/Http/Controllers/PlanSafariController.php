<?php

namespace App\Http\Controllers;

use App\Models\AddOn;
use App\Models\BikeRide;
use App\Models\Tour;
use Illuminate\Contracts\View\View;

class PlanSafariController extends Controller
{
    public function show(): View
    {
        $tours = Tour::query()->where('is_published', true)->orderBy('name')->get(['id', 'name', 'price_from']);
        $rides = BikeRide::published();

        return view('plan-safari', [
            'tours' => $tours,
            'rides' => $rides,
            'bikePrice' => BikeRide::addOnPrice(),
            'addOns' => AddOn::published(),
        ]);
    }
}

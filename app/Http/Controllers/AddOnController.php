<?php

namespace App\Http\Controllers;

use App\Models\AddOn;
use App\Models\BikeRide;
use Illuminate\Contracts\View\View;

/**
 * Add-ons for any package (balloon safari, town tour and the bike rides), and a page for each.
 */
class AddOnController extends Controller
{
    public function index(): View
    {
        return view('add-ons.index', [
            'addOns' => AddOn::published()->load('media'),
            'rides' => BikeRide::published()->load('media'),
        ]);
    }

    public function show(AddOn $addOn): View
    {
        abort_unless($addOn->is_published, 404);

        return view('add-ons.show', [
            'addOn' => $addOn,
            'others' => AddOn::published()->reject(fn (AddOn $other) => $other->is($addOn))->load('media'),
        ]);
    }
}

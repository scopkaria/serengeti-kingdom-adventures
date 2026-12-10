<?php

namespace App\Http\Controllers;

use App\Models\Traveller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Read-only wishlist links a traveller can send to travel companions. The link holds a
 * random 48-character token, shows only the first name and the trips, and stops working
 * as soon as the owner turns sharing off or creates a new link.
 */
class SharedWishlistController extends Controller
{
    public function show(string $token): View
    {
        $traveller = Traveller::query()->where('share_token', $token)->firstOrFail();

        return view('wishlist.shared', [
            'owner' => $traveller->firstName(),
            'tours' => $traveller->wishlist()->where('is_published', true)->with(['media', 'destinations'])->orderByPivot('created_at', 'desc')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->traveller($request)->startSharing();

        return back()->with('status', __('Your share link is ready. Anyone with the link can see your wishlist.'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->traveller($request)->stopSharing();

        return back()->with('status', __('Sharing is off. The old link no longer works.'));
    }

    protected function traveller(Request $request): Traveller
    {
        $traveller = $request->user('traveller');

        abort_if($traveller === null, 403);

        return $traveller;
    }
}

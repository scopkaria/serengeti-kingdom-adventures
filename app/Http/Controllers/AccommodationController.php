<?php

namespace App\Http\Controllers;

use App\Models\Accommodation;
use App\Models\Setting;

class AccommodationController extends Controller
{
    public function index()
    {
        // The hero photo uploaded under Content → Accommodation Page, falling back to a lodge photo.
        $heroImage = Setting::branding()->getFirstMediaUrl('accommodation_hero', 'hero')
            ?: Accommodation::query()
                ->where('is_published', true)
                ->has('media')
                ->orderBy('name')
                ->first()
                ?->getFirstMediaUrl('gallery', 'hero');

        return view('accommodation.index', compact('heroImage'));
    }

    public function show(Accommodation $accommodation)
    {
        abort_unless($accommodation->is_published, 404);

        $accommodation->load(['destination', 'media']);

        // Other stays and itineraries in the same destination, for "nearby" sections and internal links.
        $nearbyStays = $accommodation->destination
            ? $accommodation->destination->accommodations()
                ->where('is_published', true)
                ->whereKeyNot($accommodation->getKey())
                ->with(['destination', 'media'])
                ->orderBy('name')
                ->limit(3)
                ->get()
            : collect();

        $relatedTours = $accommodation->destination
            ? $accommodation->destination->tours()
                ->where('is_published', true)
                ->with(['destinations', 'media'])
                ->orderByDesc('is_featured')
                ->limit(3)
                ->get()
            : collect();

        return view('accommodation.show', compact('accommodation', 'nearbyStays', 'relatedTours'));
    }
}

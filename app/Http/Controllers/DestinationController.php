<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Setting;
use App\Models\Tour;

class DestinationController extends Controller
{
    public function index()
    {
        // The hero photo uploaded under Content → Destinations Page, falling back to a featured safari's photo.
        $heroImage = Setting::branding()->getFirstMediaUrl('destinations_hero', 'hero')
            ?: Tour::query()
                ->where('type', 'safari')
                ->where('is_published', true)
                ->whereHas('media', fn ($query) => $query->where('collection_name', 'featured_image'))
                ->orderByDesc('is_featured')
                ->first()
                ?->getFirstMediaUrl('featured_image', 'hero');

        return view('destinations.index', compact('heroImage'));
    }

    public function show(Destination $destination)
    {
        abort_unless($destination->is_published, 404);

        $destination->load([
            'tours' => fn ($query) => $query->where('is_published', true)->with('media'),
            'accommodations' => fn ($query) => $query->where('is_published', true)->with('media'),
            'media',
        ]);

        $otherDestinations = Destination::query()
            ->where('is_published', true)
            ->whereKeyNot($destination->getKey())
            ->with(['media', 'tours.media'])
            ->orderByDesc('is_featured')
            ->inRandomOrder()
            ->limit(4)
            ->get();

        return view('destinations.show', compact('destination', 'otherDestinations'));
    }
}

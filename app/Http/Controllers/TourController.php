<?php

namespace App\Http\Controllers;

use App\Models\Accommodation;
use App\Models\Setting;
use App\Models\Tour;
use Illuminate\Contracts\View\View;

class TourController extends Controller
{
    public function safari(): View
    {
        return $this->renderIndex(['safari', 'combo'], 'safari');
    }

    public function trekking(): View
    {
        return $this->renderIndex(['trekking'], 'trekking');
    }

    public function zanzibar(): View
    {
        return $this->renderIndex(['zanzibar'], 'zanzibar');
    }

    public function showSafari(Tour $tour): View
    {
        return $this->renderShow($tour, ['safari', 'combo'], 'safari');
    }

    public function showTrekking(Tour $tour): View
    {
        return $this->renderShow($tour, ['trekking'], 'trekking');
    }

    public function showZanzibar(Tour $tour): View
    {
        return $this->renderShow($tour, ['zanzibar'], 'zanzibar');
    }

    /**
     * @param  array<int, string>  $types
     */
    private function renderIndex(array $types, string $type): View
    {
        // The hero photo uploaded under Content → Tours Pages, falling back to a featured tour's photo.
        $heroImage = Setting::branding()->getFirstMediaUrl("tours_{$type}_hero", 'hero')
            ?: Tour::query()
                ->whereIn('type', $types)
                ->where('is_published', true)
                ->whereHas('media', fn ($query) => $query->where('collection_name', 'featured_image'))
                ->orderByDesc('is_featured')
                ->orderBy('name')
                ->first()
                ?->getFirstMediaUrl('featured_image', 'hero');

        return view('tours.index', ['types' => $types, 'type' => $type, 'heroImage' => $heroImage]);
    }

    /**
     * @param  array<int, string>  $types
     */
    private function renderShow(Tour $tour, array $types, string $type): View
    {
        abort_unless($tour->is_published && in_array($tour->type, $types, true), 404);

        $tour->load('destinations', 'categories', 'testimonials');

        $destinationIds = $tour->destinations->pluck('id');

        $relatedAccommodations = $destinationIds->isNotEmpty()
            ? Accommodation::query()
                ->where('is_published', true)
                ->whereIn('destination_id', $destinationIds)
                ->limit(3)
                ->get()
            : collect();

        $relatedTours = Tour::query()
            ->where('is_published', true)
            ->where('type', $tour->type)
            ->where('id', '!=', $tour->id)
            ->inRandomOrder()
            ->limit(3)
            ->get();

        return view('tours.show', compact('tour', 'type', 'relatedAccommodations', 'relatedTours'));
    }
}

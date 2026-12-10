<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\Page;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\Tour;

class HomeController extends Controller
{
    public function __invoke()
    {
        // "Signature Journeys": real safari/destination tours (Serengeti,
        // Ngorongoro, Tarangire, etc.) — not treks or beach-only packages.
        $featuredTours = Tour::query()
            ->where('is_published', true)
            ->where('type', 'safari')
            ->latest()
            ->limit(6)
            ->get();

        $destinations = Destination::query()
            ->where('is_published', true)
            ->with('tours')
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(8)
            ->get();

        $latestPosts = BlogPost::query()
            ->where('is_published', true)
            ->latest('published_at')
            ->limit(9)
            ->get();

        $teamMembers = TeamMember::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        // Real photography from the tour catalogue, reused for editorial storytelling
        // sections (mission/charity spotlights) that have no dedicated image of their own.
        $heroTour = $featuredTours->first(fn (Tour $tour) => $tour->getFirstMedia('featured_image'))
            ?? Tour::query()->has('media')->orderBy('id')->first();

        $charityPage = Page::where('slug', 'charity')->where('is_published', true)->first();

        $branding = Setting::branding();

        return view('home', compact(
            'featuredTours', 'destinations', 'latestPosts', 'teamMembers', 'heroTour', 'charityPage',
            'branding',
        ));
    }
}

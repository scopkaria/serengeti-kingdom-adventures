<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Tour;
use App\Support\PageDocument;

class PageController extends Controller
{
    /**
     * When a page has no featured image of its own, borrow a thematically fitting
     * (but always the *same*, deterministic) photo from the tour catalogue rather
     * than a different random one on every request.
     */
    private const HERO_FALLBACK_TYPE = [
        'frequently-asked-questions' => 'safari',
        'travel-information' => 'safari',
    ];

    public function show(Page $page)
    {
        abort_unless($page->is_published, 404);

        // Pages with a fully bespoke layout (resources/views/pages/bespoke) build their own hero.
        $isBespoke = view()->exists("pages.bespoke.{$page->slug}");

        $fallbackHeroImage = null;
        $fallbackHeroAlt = null;

        if (! $isBespoke && ! $page->getFirstMedia('featured_image')) {
            $fallbackTour = Tour::query()
                ->where('is_published', true)
                ->whereHas('media', fn ($query) => $query->where('collection_name', 'featured_image'))
                ->when(
                    self::HERO_FALLBACK_TYPE[$page->slug] ?? null,
                    fn ($query, $type) => $query->where('type', $type)
                )
                ->orderBy('id')
                ->first();

            $fallbackHeroImage = $fallbackTour?->getFirstMediaUrl('featured_image', 'hero');
            $fallbackHeroAlt = $fallbackTour?->name;
        }

        $document = $isBespoke || $page->slug === 'about-us'
            ? null
            : PageDocument::fromHtml($page->body, $page->title);

        return view('pages.show', compact('page', 'isBespoke', 'document', 'fallbackHeroImage', 'fallbackHeroAlt'));
    }
}

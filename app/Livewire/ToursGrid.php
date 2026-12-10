<?php

namespace App\Livewire;

use App\Models\Tour;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Renders the public tours grid (Safaris / Trekking / Zanzibar) and appends more
 * with a "Load More" button, instead of paginated page links.
 */
class ToursGrid extends Component
{
    protected const PER_PAGE = 12;

    /** @var array<int, string> */
    #[Locked]
    public array $types;

    public int $shown = self::PER_PAGE;

    public function loadMore(): void
    {
        $this->shown += self::PER_PAGE;
    }

    public function render(): View
    {
        $query = Tour::query()
            ->whereIn('type', $this->types)
            ->where('is_published', true)
            ->with('destinations', 'categories', 'media')
            ->orderByDesc('is_featured')
            ->orderBy('name');

        $total = $query->count();
        $tours = $query->take($this->shown)->get();

        return view('livewire.tours-grid', [
            'tours' => $tours,
            'hasMore' => $this->shown < $total,
        ]);
    }
}

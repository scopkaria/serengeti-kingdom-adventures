<?php

namespace App\Livewire;

use App\Models\Accommodation;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Renders the public accommodation grid and appends more lodges and camps with a "Load More" button,
 * instead of paginated page links (see resources/views/livewire/accommodation-grid.blade.php).
 */
class AccommodationGrid extends Component
{
    protected const PER_PAGE = 12;

    public int $shown = self::PER_PAGE;

    public function loadMore(): void
    {
        $this->shown += self::PER_PAGE;
    }

    public function render(): View
    {
        $query = Accommodation::query()
            ->where('is_published', true)
            ->with(['destination', 'media'])
            ->orderBy('name');

        $total = $query->count();
        $accommodations = $query->take($this->shown)->get();

        return view('livewire.accommodation-grid', [
            'accommodations' => $accommodations,
            'hasMore' => $this->shown < $total,
        ]);
    }
}

<?php

namespace App\Livewire;

use App\Models\Destination;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Renders the public destinations grid and appends more with a "Load More" button,
 * instead of paginated page links (see resources/views/livewire/destinations-grid.blade.php).
 */
class DestinationsGrid extends Component
{
    protected const PER_PAGE = 12;

    public int $shown = self::PER_PAGE;

    public function loadMore(): void
    {
        $this->shown += self::PER_PAGE;
    }

    public function render(): View
    {
        $query = Destination::query()
            ->where('is_published', true)
            ->with(['tours' => fn ($query) => $query->with('media')])
            ->orderBy('name');

        $total = $query->count();
        $destinations = $query->take($this->shown)->get();

        return view('livewire.destinations-grid', [
            'destinations' => $destinations,
            'hasMore' => $this->shown < $total,
        ]);
    }
}

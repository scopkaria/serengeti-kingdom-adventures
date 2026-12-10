<?php

namespace App\Http\Controllers;

use App\Models\Culture;
use Illuminate\Contracts\View\View;

/**
 * Cultures of Tanzania: the peoples guests can meet on safari, and a page for each.
 */
class CultureController extends Controller
{
    public function index(): View
    {
        return view('culture.index', [
            'cultures' => Culture::published()->load(['media', 'destinations']),
        ]);
    }

    public function show(Culture $culture): View
    {
        abort_unless($culture->is_published, 404);

        $culture->load('destinations.media');

        return view('culture.show', [
            'culture' => $culture,
            'others' => Culture::published()->reject(fn (Culture $other) => $other->is($culture))->load('media'),
        ]);
    }
}

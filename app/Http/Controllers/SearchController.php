<?php

namespace App\Http\Controllers;

use App\Support\SiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(protected SiteSearch $siteSearch) {}

    /**
     * The search results page.
     */
    public function index(Request $request): View
    {
        $query = $this->query($request);

        return view('search.index', [
            'query' => $query,
            'results' => $this->siteSearch->search($query, perType: 12)->groupBy('type'),
        ]);
    }

    /**
     * Suggestions while typing in the menu's search box (from the third letter).
     */
    public function suggest(Request $request): JsonResponse
    {
        $query = $this->query($request);

        return response()->json([
            'query' => $query,
            'results' => $this->siteSearch->search($query, perType: 3)->take(8)->values(),
            'all_url' => route('search', ['q' => $query]),
        ]);
    }

    protected function query(Request $request): string
    {
        return mb_substr(trim((string) $request->query('q', '')), 0, 100);
    }
}

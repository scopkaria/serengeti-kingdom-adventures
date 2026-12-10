@props([
    // Each route: ['name', 'url', 'track' => ['ascent' => [...], 'descent' => [...]], 'waypoints' => [...]].
    'routes' => [],
    // 'route' shows one route with its camps; 'overview' shows every route with a legend.
    'mode' => 'route',
    'label' => __('Route map'),
    // Overrides for the legend and pop-up wording (a bike route says "Route" and "Return").
    'labels' => [],
])

@if ($routes)
    <div
        data-mountain-map="{{ json_encode([
            'mode' => $mode,
            'routes' => array_values($routes),
            'labels' => $labels + [
                'ascent' => __('Ascent'),
                'descent' => __('Descent'),
                'gate' => __('Gate / trailhead'),
                'camp' => __('Camp or hut'),
                'summit' => __('Summit'),
                'view' => __('View route guide'),
                'routes' => __('Routes'),
                'heights' => __('Zoom in to see the height of every camp.'),
            ],
        ]) }}"
        role="region"
        aria-label="{{ $label }}"
        {{ $attributes->class('safari-map mountain-map relative isolate z-0 h-[440px] w-full overflow-hidden rounded-sm bg-safari-50 sm:h-[600px]') }}
    >
        <noscript>
            <ul class="p-6 text-sm text-ink-700">
                @foreach ($routes as $route)
                    <li>{{ $route['name'] }}</li>
                @endforeach
            </ul>
        </noscript>
    </div>
@endif

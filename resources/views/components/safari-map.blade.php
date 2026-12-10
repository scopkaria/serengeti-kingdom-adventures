@props([
    // Points from Destination::mapPoint() / Tour::routePoints().
    'points' => [],
    // 'route' joins the points in order; 'place' highlights the point marked 'current'.
    'mode' => 'place',
    'label' => __('Map'),
])

@if ($points)
    <div
        data-safari-map="{{ json_encode([
            'mode' => $mode,
            'points' => array_values($points),
            'labels' => [
                'start' => __('Start'),
                'startFinish' => __('Start & finish'),
                'explore' => __('Explore destination'),
                'flight' => __('Flight'),
                'drive' => __('Drive'),
                'byFlight' => __('Arrive by flight'),
                'byRoad' => __('Arrive by road'),
                'stop' => __('Stop on the route'),
                'park' => __('Park or wildlife area'),
            ],
        ]) }}"
        role="region"
        aria-label="{{ $label }}"
        {{ $attributes->class(['safari-map relative isolate z-0 w-full overflow-hidden rounded-sm bg-safari-50', $mode === 'route' ? 'h-[440px] sm:h-[600px]' : 'h-[360px] sm:h-[460px]']) }}
    >
        <noscript>
            <ul class="p-6 text-sm text-ink-700">
                @foreach ($points as $point)
                    <li>{{ $point['name'] }}</li>
                @endforeach
            </ul>
        </noscript>
    </div>
@endif

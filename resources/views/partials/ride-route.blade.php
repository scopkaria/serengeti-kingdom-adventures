{{-- A bike ride's mapped route: facts, map with numbered stops, elevation profile and printed map. Needs $tour. --}}
@php
    $rideWaypoints = $tour->rideWaypoints();
    $rideProfile = $tour->rideProfile();
    $routeMapImage = $tour->getFirstMedia('route_map');
@endphp

@if ($tour->hasRide())
    <section id="ride" class="mt-12 scroll-mt-28" data-mountain-map-scope data-ride-map>
        <h2 class="font-display text-2xl font-semibold text-ink-900">{{ __('Cycling Route') }}</h2>
        <p class="mt-3 text-[15px] leading-relaxed text-ink-700">
            {{ __('The route as it runs on the ground, mapped on OpenStreetMap. The solid line is the ride out and the dashed line the way back. Press a stop in the list to find it on the map.') }}
            @if (filled($tour->ride['ascent_m'] ?? null))
                {{ __('About :metres m of climbing in all.', ['metres' => \App\Support\Altitude::number((int) $tour->ride['ascent_m'])]) }}
            @endif
        </p>

        <x-mountain-map class="mt-6" mode="route" :label="__('Map of the :route', ['route' => $tour->name])" :routes="[$tour->rideMapRoute()]" :labels="[
            'ascent' => __('Ride out'),
            'descent' => __('Return route'),
            'gate' => __('Start / finish'),
            'camp' => __('Stop'),
            'summit' => __('Highest point'),
        ]" />

        <ol class="mt-6 grid gap-x-8 gap-y-1 sm:grid-cols-2">
            @foreach ($rideWaypoints as $index => $point)
                <li>
                    <button type="button" data-waypoint="{{ $index }}" class="group flex w-full items-center gap-3 border-b border-safari-100 py-2.5 text-left transition hover:border-safari-400">
                        <span @class([
                            'flex h-7 w-7 flex-shrink-0 items-center justify-center text-[11px] font-bold text-white',
                            'rounded-full bg-[#b8432f]' => $point['kind'] === 'summit',
                            'rounded-sm bg-safari-600' => $point['kind'] === 'gate',
                            'rounded-full bg-ink-500' => $point['kind'] === 'landmark',
                            'rounded-full bg-espresso-950' => in_array($point['kind'], ['camp', 'hut'], true),
                        ])>{!! $point['kind'] === 'summit' ? '&#9650;' : $index + 1 !!}</span>
                        <span class="min-w-0 flex-1 truncate text-[15px] font-semibold text-ink-900 group-hover:text-safari-700">{{ $point['name'] }}</span>
                        @if ($point['altitude'])
                            <span class="flex-shrink-0 text-sm tabular-nums text-ink-600">{{ \App\Support\Altitude::number($point['altitude']) }} m</span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ol>

        @if (count($rideProfile) >= 3)
            <h3 class="mt-10 font-display text-lg font-semibold text-ink-900">{{ __('Elevation Profile') }}</h3>
            <x-altitude-profile class="mt-4" :points="$rideProfile" />
        @endif

        @if ($routeMapImage)
            <figure class="mt-10">
                <a href="{{ $routeMapImage->getUrl() }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg ring-1 ring-safari-100 transition hover:ring-safari-400">
                    <img src="{{ $routeMapImage->getUrl() }}" alt="{{ \App\Support\Seo::altText($routeMapImage, __('Map of the :route', ['route' => $tour->name])) }}" loading="lazy" class="w-full">
                </a>
                <figcaption class="mt-2 text-sm text-ink-600">{{ __('Our printed route map. Press it to open it full size.') }}</figcaption>
            </figure>
        @endif
    </section>
@endif

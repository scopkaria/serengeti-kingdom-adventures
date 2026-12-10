@props([
    // From MountainRoute::altitudeProfile(): [['name', 'altitude', 'kind'], ...] in walking order.
    'points' => [],
])

@php
    $count = count($points);

    if ($count >= 3) {
        $width = max(720, $count * 84);
        $height = 340;
        $left = 84;
        $right = 92;
        $top = 58;
        $bottom = 104;
        $altitudes = array_column($points, 'altitude');
        $floor = (int) (floor(min($altitudes) / 500) * 500);
        $ceiling = (int) (ceil((max($altitudes) + 150) / 500) * 500);
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $x = fn (int $index) => round($left + ($count > 1 ? $index * $plotWidth / ($count - 1) : 0), 1);
        $y = fn (int $altitude) => round($top + $plotHeight - ($altitude - $floor) / max(1, $ceiling - $floor) * $plotHeight, 1);
        $line = collect($points)->map(fn (array $point, int $index) => $x($index).','.$y($point['altitude']))->implode(' ');
        $baseline = $top + $plotHeight;
        $gridStep = ($ceiling - $floor) > 3000 ? 1000 : 500;
        $highest = max($altitudes);
    }
@endphp

@if ($count >= 3)
    <figure {{ $attributes->class('altitude-profile') }}>
        <div class="overflow-x-auto rounded-sm bg-white ring-1 ring-safari-100">
            <svg viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ __('Altitude profile') }}" style="min-width: {{ min($width, 720) }}px" class="block h-auto w-full">
                <defs>
                    <linearGradient id="altitude-fill" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#a5522a" stop-opacity="0.35" />
                        <stop offset="1" stop-color="#a5522a" stop-opacity="0.03" />
                    </linearGradient>
                </defs>

                @for ($grid = $floor; $grid <= $ceiling; $grid += $gridStep)
                    <line x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ $y($grid) }}" y2="{{ $y($grid) }}" stroke="#eadfd1" stroke-width="1" />
                    <text x="{{ $left - 8 }}" y="{{ $y($grid) + 4 }}" text-anchor="end" font-size="11" fill="#6b625b">{{ \App\Support\Altitude::number($grid) }} m</text>
                    <text x="{{ $width - $right + 8 }}" y="{{ $y($grid) + 4 }}" text-anchor="start" font-size="11" fill="#9a8d82">{{ \App\Support\Altitude::number(\App\Support\Altitude::feet($grid)) }} ft</text>
                @endfor

                <polygon points="{{ $left }},{{ $baseline }} {{ $line }} {{ $x($count - 1) }},{{ $baseline }}" fill="url(#altitude-fill)" />
                <polyline points="{{ $line }}" fill="none" stroke="#a5522a" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />

                @foreach ($points as $index => $point)
                    @php
                        $isSummit = $point['kind'] === 'summit' || $point['altitude'] === $highest;
                        $px = $x($index);
                        $py = $y($point['altitude']);
                    @endphp
                    <line x1="{{ $px }}" x2="{{ $px }}" y1="{{ $py }}" y2="{{ $baseline }}" stroke="#d9c3ad" stroke-width="1" stroke-dasharray="2 4" />
                    <circle cx="{{ $px }}" cy="{{ $py }}" r="{{ $isSummit ? 6 : 4.5 }}" fill="{{ $isSummit ? '#b8432f' : '#2a1609' }}" stroke="#fff" stroke-width="2" />
                    <text x="{{ $px }}" y="{{ $py - 24 }}" text-anchor="middle" font-size="11" font-weight="700" fill="{{ $isSummit ? '#b8432f' : '#2a1609' }}">{{ \App\Support\Altitude::number($point['altitude']) }} m</text>
                    <text x="{{ $px }}" y="{{ $py - 11 }}" text-anchor="middle" font-size="10" fill="{{ $isSummit ? '#b8432f' : '#6b625b' }}">{{ \App\Support\Altitude::number(\App\Support\Altitude::feet($point['altitude'])) }} ft</text>
                    <text x="{{ $px }}" y="{{ $baseline + 16 }}" text-anchor="end" font-size="11" fill="#3d3631" transform="rotate(-38 {{ $px }} {{ $baseline + 16 }})">{{ $point['name'] }}</text>
                @endforeach
            </svg>
        </div>
        <figcaption class="mt-3 text-xs text-ink-500">{{ __('Altitude in metres and feet at each gate, camp and high point, in walking order. Distances between points are not to scale.') }}</figcaption>
    </figure>
@endif

@props(['code'])

{{-- Small inline country flags (emoji flags render as plain letters on Windows). --}}
<svg {{ $attributes->class('inline-block h-3.5 w-5 flex-shrink-0 overflow-hidden rounded-[3px] ring-1 ring-black/10') }} viewBox="0 0 30 20" role="img" aria-label="{{ ['us' => 'United States', 'tz' => 'Tanzania'][$code] ?? strtoupper($code) }}">
    @if ($code === 'us')
        <rect width="30" height="20" fill="#B22234" />
        @foreach ([1, 3, 5, 7, 9, 11] as $stripe)
            <rect y="{{ $stripe * 20 / 13 }}" width="30" height="{{ 20 / 13 }}" fill="#fff" />
        @endforeach
        <rect width="12" height="{{ 7 * 20 / 13 }}" fill="#3C3B6E" />
        @foreach ([[2, 2], [6, 2], [10, 2], [4, 4.5], [8, 4.5], [2, 7], [6, 7], [10, 7], [4, 9.5], [8, 9.5]] as [$x, $y])
            <circle cx="{{ $x }}" cy="{{ $y }}" r="0.7" fill="#fff" />
        @endforeach
    @elseif ($code === 'tz')
        <rect width="30" height="20" fill="#1EB53A" />
        <path d="M30 0v20H0z" fill="#00A3DD" />
        <path d="M0 20L30 0" stroke="#FCD116" stroke-width="9" />
        <path d="M0 20L30 0" stroke="#000" stroke-width="6" />
    @endif
</svg>

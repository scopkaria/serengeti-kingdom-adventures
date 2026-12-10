@props(['level' => 0, 'label' => null, 'tone' => 'light'])

{{-- Four bars filled up to the route's difficulty level (1 moderate … 4 strenuous). --}}
@if ($level)
    <span {{ $attributes->class('inline-flex items-center gap-2') }} title="{{ $label }}">
        <span class="flex items-end gap-0.5" aria-hidden="true">
            @foreach ([1, 2, 3, 4] as $bar)
                <span @class([
                    'w-1.5 rounded-sm',
                    ['h-2', 'h-3', 'h-4', 'h-5'][$bar - 1],
                    $bar <= $level ? ($level >= 4 ? 'bg-[#b8432f]' : 'bg-safari-600') : ($tone === 'dark' ? 'bg-white/25' : 'bg-safari-200'),
                ])></span>
            @endforeach
        </span>
        @if ($label)
            <span>{{ $label }}</span>
        @endif
    </span>
@endif

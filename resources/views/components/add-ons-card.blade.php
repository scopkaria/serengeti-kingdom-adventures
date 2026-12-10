@props([
    // The package the add-ons would be added to.
    'tour' => null,
])

@php
    $bikePrice = \App\Models\BikeRide::addOnPrice();
    $hasRides = $bikePrice > 0 && \App\Models\BikeRide::query()->where('is_published', true)->exists();
    $addOns = \App\Models\AddOn::published();
@endphp

{{-- Every add-on with its price per person; they are ticked on the trip request form. --}}
@if ($hasRides || $addOns->isNotEmpty())
    <div {{ $attributes->class('rounded-2xl bg-espresso-950 p-6 text-white shadow-sm') }} data-add-ons-card>
        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Add-ons for any trip') }}</p>
        <h3 class="mt-2 font-display text-xl font-semibold">{{ __('Add to your trip') }}</h3>
        <ul class="mt-4 space-y-3 text-sm">
            @if ($hasRides)
                <li class="flex items-baseline justify-between gap-3 border-b border-white/10 pb-3">
                    <a href="{{ route('cycling.index') }}" class="text-white hover:text-safari-300">{{ __('Guided bike ride') }}</a>
                    <span class="flex-shrink-0 text-white/70">{{ '$'.number_format($bikePrice) }}</span>
                </li>
            @endif
            @foreach ($addOns as $addOn)
                <li class="flex items-baseline justify-between gap-3 border-b border-white/10 pb-3">
                    <a href="{{ route('add-ons.show', $addOn->slug) }}" class="text-white hover:text-safari-300">{{ $addOn->name }}</a>
                    <span class="flex-shrink-0 text-right text-white/70">{{ $addOn->priceLabel() ?? __('On request') }}</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-3 text-xs text-white/60">{{ __('Prices per person.') }}</p>
        <a href="{{ route('plan-safari').($tour ? '?tour_id='.$tour->id : '') }}" class="btn-solid mt-4 flex">{{ __('Add to My Trip') }}</a>
    </div>
@endif

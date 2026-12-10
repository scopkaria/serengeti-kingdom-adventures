@props([
    // The package the ride would be added to (on a tour page), or null.
    'tour' => null,
    // A ride to preselect (on a ride page), or null.
    'ride' => null,
])

@php
    $query = array_filter(['tour_id' => $tour?->id, 'bike' => 1, 'bike_ride_id' => $ride?->id]);
@endphp

{{-- The bike ride add-on: a set price per person, added to any package on the trip request form. --}}
<div {{ $attributes->class('rounded-2xl bg-espresso-950 p-6 text-white shadow-sm') }} data-bike-addon>
    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Add-on for any trip') }}</p>
    <h3 class="mt-2 font-display text-xl font-semibold">{{ $ride ? __('Add this ride to your trip') : __('Add a guided bike ride') }}</h3>
    <p class="mt-2 text-sm text-white/75">
        {{ __(':price per person, added to any safari, Kilimanjaro climb or beach holiday. Bikes, helmets and a guide included.', ['price' => '$'.number_format(\App\Models\BikeRide::addOnPrice())]) }}
    </p>
    <a href="{{ route('plan-safari').'?'.http_build_query($query) }}" class="btn-solid mt-4 flex">{{ __('Add to My Trip') }}</a>
    @unless ($ride)
        <a href="{{ route('cycling.index') }}" class="mt-3 block text-center text-xs font-semibold uppercase tracking-[0.14em] text-safari-300 hover:text-white">{{ __('See the bike rides') }} &rarr;</a>
    @endunless
</div>

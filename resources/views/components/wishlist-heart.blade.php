@props(['tour', 'labelled' => false])

{{-- Save / remove a trip. Rendered "not saved" for everyone (pages may be cached); resources/js/wishlist.js sets aria-pressed for the signed-in traveller and handles the click. --}}
<button
    type="button"
    data-wishlist-toggle="{{ $tour->id }}"
    data-label-save="{{ __('Save :trip to your wishlist', ['trip' => $tour->name]) }}"
    data-label-remove="{{ __('Remove :trip from your wishlist', ['trip' => $tour->name]) }}"
    aria-pressed="false"
    aria-label="{{ __('Save :trip to your wishlist', ['trip' => $tour->name]) }}"
    {{ $attributes->class([
        'wishlist-heart group/heart inline-flex items-center justify-center gap-2 transition',
        'h-11 w-11 rounded-full bg-white/95 text-safari-700 shadow-md ring-1 ring-black/5 hover:scale-105' => ! $labelled,
        'rounded-sm border border-safari-600 px-5 py-3 text-xs font-semibold uppercase tracking-[0.12em] text-safari-700 hover:bg-safari-50' => $labelled,
    ]) }}
>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" class="wishlist-heart__icon h-5 w-5" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
    </svg>
    @if ($labelled)
        <span class="wishlist-heart__save">{{ __('Save to Wishlist') }}</span>
        <span class="wishlist-heart__saved">{{ __('Saved to Wishlist') }}</span>
    @endif
</button>

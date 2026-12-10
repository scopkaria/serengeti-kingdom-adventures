@php
    $rows = array_filter([
        __('Safari') => $inquiry->tour?->name,
        __('Travel dates') => $inquiry->preferred_travel_dates,
        __('Travellers') => $inquiry->traveler_count,
        __('Bike ride') => $inquiry->wants_bike_ride ? ($inquiry->bikeRide?->name ?? __('Yes, help me choose')) : null,
        __('Add-ons') => collect($inquiry->add_ons)->pluck('name')->implode(', ') ?: null,
        __('Estimate') => $inquiry->estimated_total ? '$'.number_format((float) $inquiry->estimated_total) : null,
    ], fn ($value) => filled($value));
@endphp

<x-email-layout
    :title="__('We have your trip request, :name', ['name' => $firstName])"
    :preheader="__('Our team typically responds within 24 hours.')"
    :hero-image="$heroImage"
    :heading="__('Thank you, :name', ['name' => $firstName])"
    :button-text="__('Explore Our Journeys')"
    :button-url="route('tours.index', ['locale' => $locale])"
>
    <p style="margin:0 0 16px;">{{ __('We have received your trip request and one of our Tanzania-based safari experts is already looking at it. We typically respond within 24 hours with ideas, dates and a first price.') }}</p>

    @if ($rows)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 24px;border-top:1px solid #f3e6da;">
            @foreach ($rows as $label => $value)
                <tr>
                    <td style="padding:10px 12px 10px 0;border-bottom:1px solid #f3e6da;font-size:13px;letter-spacing:1px;text-transform:uppercase;color:#8f7564;width:38%;vertical-align:top;">{{ $label }}</td>
                    <td style="padding:10px 0;border-bottom:1px solid #f3e6da;font-size:15px;color:#2a1609;vertical-align:top;">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($inquiry->estimated_total)
        <p style="margin:0 0 16px;font-size:14px;color:#6e5444;">{{ __('The estimate is a starting price per traveller added up for your group; your final quote depends on dates, camps and the season.') }}</p>
    @endif

    <p style="margin:0 0 16px;">{{ __('Want to talk sooner? Reply to this email or message us on WhatsApp.') }}</p>
</x-email-layout>

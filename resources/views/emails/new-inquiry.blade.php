@php
    $rows = array_filter([
        'Name' => $inquiry->full_name,
        'Email' => $inquiry->email,
        'Phone / WhatsApp' => $inquiry->phone,
        'Preferred travel dates' => $inquiry->preferred_travel_dates,
        'Number of travelers' => $inquiry->traveler_count,
        'Countries of interest' => $inquiry->countries_of_interest,
        'Safari type' => $inquiry->safari_type,
        'Tour' => $inquiry->tour?->name,
        'Bike ride add-on' => $inquiry->wants_bike_ride ? ($inquiry->bikeRide?->name ?? 'Yes (help them choose)') : null,
        'Add-ons' => $inquiry->add_ons ? collect($inquiry->add_ons)->map(fn ($addOn) => $addOn['name'].($addOn['price_from'] ? ' (from $'.number_format($addOn['price_from']).' pp)' : ' (price on request)'))->implode(', ') : null,
        'Estimate shown' => $inquiry->estimated_total ? '$'.number_format((float) $inquiry->estimated_total) : null,
        'Newsletter' => $inquiry->wants_newsletter ? 'Subscribed to news and offers' : null,
    ], fn ($value) => filled($value));
@endphp

<x-email-layout title="New Safari Inquiry" heading="New Safari Inquiry" button-text="View in admin" :button-url="url('/admin/inquiries')">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border-top:1px solid #f3e6da;">
        @foreach ($rows as $label => $value)
            <tr>
                <td style="padding:10px 12px 10px 0;border-bottom:1px solid #f3e6da;font-size:13px;color:#8f7564;width:38%;vertical-align:top;">{{ $label }}</td>
                <td style="padding:10px 0;border-bottom:1px solid #f3e6da;font-size:15px;color:#2a1609;vertical-align:top;">{{ $value }}</td>
            </tr>
        @endforeach
    </table>

    @if ($inquiry->message)
        <p style="margin:0 0 6px;font-weight:600;">Message</p>
        <p style="margin:0 0 16px;white-space:pre-line;">{{ $inquiry->message }}</p>
    @endif
</x-email-layout>

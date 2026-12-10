<?php

namespace App\Http\Controllers;

use App\Mail\InquiryConfirmation;
use App\Mail\NewInquiryReceived;
use App\Models\AddOn;
use App\Models\BikeRide;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\Tour;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class InquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'preferred_travel_dates' => ['nullable', 'string', 'max:255'],
            'traveler_count' => ['nullable', 'integer', 'min:1'],
            'countries_of_interest' => ['nullable', 'string', 'max:255'],
            'safari_type' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            'tour_id' => ['nullable', Rule::exists('tours', 'id')->whereNot('type', BikeRide::TYPE)],
            'wants_bike_ride' => ['nullable', 'boolean'],
            'bike_ride_id' => ['nullable', Rule::exists('tours', 'id')->where('type', BikeRide::TYPE)],
            'add_ons' => ['nullable', 'array'],
            'add_ons.*' => ['integer', Rule::exists('add_ons', 'id')->where('is_published', true)],
        ]);

        // The chosen add-ons as priced right now, so later price changes do not alter the request.
        $data['add_ons'] = AddOn::query()->whereKey($data['add_ons'] ?? [])->orderBy('sort_order')->get()
            ->map(fn (AddOn $addOn) => ['id' => $addOn->id, 'name' => $addOn->name, 'price_from' => (float) $addOn->price_from ?: null, 'price_to' => (float) $addOn->price_to ?: null])
            ->values()
            ->all() ?: null;

        $data['wants_bike_ride'] = $request->boolean('wants_bike_ride') || filled($data['bike_ride_id'] ?? null);
        $data['bike_ride_id'] = $data['wants_bike_ride'] ? ($data['bike_ride_id'] ?? null) : null;
        $data['estimated_total'] = $this->estimate($data);

        $data['wants_newsletter'] = $request->boolean('wants_newsletter');

        $inquiry = Inquiry::create($data);

        $notifyEmail = Setting::get('contact_email', config('mail.from.address'));

        // The inquiry is already saved (and visible in the admin), so a mail server problem
        // must not show the visitor an error page.
        rescue(fn () => Mail::to($notifyEmail)->send(new NewInquiryReceived($inquiry)));
        rescue(fn () => Mail::to($inquiry->email, $inquiry->full_name)->locale($this->locale($request))->send(new InquiryConfirmation($inquiry)));

        if ($inquiry->wants_newsletter && ! Subscriber::query()->active()->where('email', mb_strtolower(trim($inquiry->email)))->exists()) {
            NewsletterController::welcome(Subscriber::subscribe($inquiry->email, [
                'name' => $inquiry->full_name,
                'locale' => $this->locale($request),
                'source' => 'trip_request',
                'ip_address' => $request->ip(),
            ]));
        }

        return back()->with('status', __('Thank you! Our team typically responds within 24 hours.'));
    }

    /**
     * The language of the page the form was sent from (the form posts to an address without
     * a language), so the traveller's emails are in their language.
     */
    protected function locale(Request $request): string
    {
        $locale = (string) $request->input('locale');

        return array_key_exists($locale, Locales::all()) ? $locale : Locales::default();
    }

    /**
     * The package's starting price and the bike ride add-on, for each traveller, or null
     * when there is nothing to price.
     *
     * @param  array<string, mixed>  $data
     */
    protected function estimate(array $data): ?float
    {
        $travellers = max(1, (int) ($data['traveler_count'] ?? 1));
        $packagePrice = filled($data['tour_id'] ?? null) ? (float) Tour::query()->whereKey($data['tour_id'])->value('price_from') : 0.0;
        $bikePrice = $data['wants_bike_ride'] ? BikeRide::addOnPrice() : 0;
        $addOnsPrice = array_sum(array_map(fn (array $addOn) => (float) ($addOn['price_from'] ?? 0), $data['add_ons'] ?? []));
        $total = ($packagePrice + $bikePrice + $addOnsPrice) * $travellers;

        return $total > 0 ? $total : null;
    }
}

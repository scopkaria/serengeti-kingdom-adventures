<?php

namespace App\Http\Controllers;

use App\Mail\NewInquiryReceived;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\Traveller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * The traveller's wishlist. Pages that show it are never cached (PreventPageCaching);
 * the heart buttons on cached pages read the wishlist through state() instead.
 */
class WishlistController extends Controller
{
    public function show(Request $request): View
    {
        $traveller = $request->user('traveller');

        // ?add= only pre-selects the trip on the sign-in form. Signed-in travellers save
        // trips with a POST (toggle), so a link on another site can never change a wishlist.
        $pendingTour = $traveller ? null : $this->publishedTour($request->integer('add'));

        return view('wishlist.show', [
            'traveller' => $traveller,
            'tours' => $traveller ? $this->tours($traveller) : collect(),
            'pendingTour' => $pendingTour,
        ]);
    }

    /**
     * What the heart buttons need on any page: who is signed in, which trips are saved,
     * and a CSRF token for this visitor's session (cached pages cannot carry one).
     */
    public function state(Request $request): JsonResponse
    {
        $traveller = $request->user('traveller');

        return response()->json([
            'signedIn' => $traveller !== null,
            'tourIds' => $traveller ? $traveller->wishlist()->pluck('tours.id')->all() : [],
            'csrfToken' => csrf_token(),
        ]);
    }

    public function toggle(Request $request, Tour $tour): JsonResponse
    {
        $traveller = $request->user('traveller');

        if ($traveller === null) {
            return response()->json(['signInUrl' => route('wishlist.show', ['add' => $tour->id])], 401);
        }

        abort_unless($tour->is_published, 404);

        $saved = ! $traveller->wishlist()->whereKey($tour->id)->exists();
        $saved
            ? $traveller->wishlist()->syncWithoutDetaching([$tour->id])
            : $traveller->wishlist()->detach($tour->id);

        return response()->json(['saved' => $saved, 'count' => $traveller->wishlist()->count()]);
    }

    /**
     * Send the whole wishlist to the team as one inquiry, with the traveller's verified
     * name and email address.
     */
    public function requestQuote(Request $request): RedirectResponse
    {
        $traveller = $this->traveller($request);

        $data = $request->validate([
            'preferred_travel_dates' => ['nullable', 'string', 'max:255'],
            'traveler_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        $tours = $this->tours($traveller);

        if ($tours->isEmpty()) {
            return back()->withErrors(['wishlist' => __('Save at least one trip before requesting a quote.')]);
        }

        $inquiry = Inquiry::create([
            'full_name' => $traveller->name,
            'email' => $traveller->email,
            'phone' => $data['phone'] ?? null,
            'preferred_travel_dates' => $data['preferred_travel_dates'] ?? null,
            'traveler_count' => $data['traveler_count'] ?? null,
            'tour_id' => $tours->first()->id,
            'message' => trim("Wishlist:\n".$tours->map(fn (Tour $tour) => '- '.$tour->getTranslation('name', 'en'))->implode("\n")
                ."\n\n".($data['message'] ?? '')),
        ]);

        // The inquiry is already saved (and visible in the admin), so a mail server problem
        // must not show the traveller an error page.
        rescue(fn () => Mail::to(Setting::get('contact_email', config('mail.from.address')))->send(new NewInquiryReceived($inquiry)));

        return back()->with('status', __('Thank you! Our team typically responds within 24 hours.'));
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $this->traveller($request)->setWantsUpdates($request->boolean('wants_updates'));

        return back()->with('status', __('Your preferences have been saved.'));
    }

    /**
     * Delete the traveller, their wishlist and their sign-in history, and sign them out.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $traveller = $this->traveller($request);

        Auth::guard('traveller')->logout();
        $traveller->wishlist()->detach();
        $traveller->delete();
        $request->session()->regenerateToken();

        return redirect()->route('wishlist.show')->with('status', __('Your wishlist and details have been deleted.'));
    }

    protected function traveller(Request $request): Traveller
    {
        $traveller = $request->user('traveller');

        abort_if($traveller === null, 403);

        return $traveller;
    }

    protected function publishedTour(int $id): ?Tour
    {
        return $id > 0 ? Tour::query()->whereKey($id)->where('is_published', true)->first() : null;
    }

    /**
     * @return Collection<int, Tour>
     */
    protected function tours(Traveller $traveller)
    {
        return $traveller->wishlist()
            ->where('is_published', true)
            ->with(['media', 'destinations'])
            ->orderByPivot('created_at', 'desc')
            ->get();
    }
}

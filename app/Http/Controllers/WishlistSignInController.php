<?php

namespace App\Http\Controllers;

use App\Mail\WishlistSignInLink;
use App\Models\Tour;
use App\Models\TravellerLoginToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Passwordless sign-in for the wishlist: the visitor enters their name and email, we
 * email a single-use link, and opening it (then pressing the button) signs them in.
 * The extra button press stops email link scanners from using up the link.
 */
class WishlistSignInController extends Controller
{
    /** Travellers stay signed in on this device for 60 days. */
    protected const REMEMBER_MINUTES = 60 * 24 * 60;

    public function sendLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'wants_updates' => ['nullable', 'boolean'],
            'tour_id' => ['nullable', 'integer'],
        ]);

        // Bots fill in the hidden "website" field; they get the same answer as people.
        if (blank($request->input('website'))) {
            $pendingTourId = isset($data['tour_id'])
                ? Tour::query()->whereKey($data['tour_id'])->where('is_published', true)->value('id')
                : null;

            $token = TravellerLoginToken::issue($data['email'], $data['name'], app()->getLocale(), $request->boolean('wants_updates'), $pendingTourId);

            try {
                Mail::to($data['email'])
                    ->locale(app()->getLocale())
                    ->send(new WishlistSignInLink($data['name'], route('wishlist.confirm', ['token' => $token]), TravellerLoginToken::LIFETIME_MINUTES));
            } catch (Throwable $exception) {
                // The mail server refused or is misconfigured: log it for the team, drop the
                // unusable link and tell the visitor, rather than showing an error page.
                report($exception);
                TravellerLoginToken::query()->where('token_hash', TravellerLoginToken::hash($token))->delete();

                return back()->withInput()->withErrors(['email' => __('We could not send the email right now. Please try again in a few minutes, or contact us and we will help.')]);
            }
        }

        return redirect()->route('wishlist.show')->with('link_sent', $data['email']);
    }

    public function confirm(string $token): View
    {
        return view('wishlist.confirm', [
            'token' => $token,
            'isValid' => TravellerLoginToken::findValid($token) !== null,
        ]);
    }

    public function signIn(Request $request, string $token): RedirectResponse
    {
        $traveller = TravellerLoginToken::consume($token);

        if ($traveller === null) {
            return redirect()->route('wishlist.show')->withErrors(['link' => __('This link has expired or has already been used. Enter your email address to receive a new one.')]);
        }

        $guard = Auth::guard('traveller');
        $guard->setRememberDuration(static::REMEMBER_MINUTES);
        $guard->login($traveller, remember: true);
        $request->session()->regenerate();

        return redirect()->route('wishlist.show')->with('status', __('Welcome, :name! Your wishlist is ready.', ['name' => $traveller->firstName()]));
    }

    public function signOut(Request $request): RedirectResponse
    {
        Auth::guard('traveller')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('wishlist.show')->with('status', __('You have signed out of your wishlist.'));
    }
}

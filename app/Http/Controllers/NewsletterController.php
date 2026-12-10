<?php

namespace App\Http\Controllers;

use App\Mail\NewsletterWelcome;
use App\Models\Subscriber;
use App\Support\Brevo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    /**
     * Subscribes a visitor (newsletter popup and footer form). New subscribers get the
     * welcome email and are added to the Brevo list when Brevo is connected.
     */
    public function subscribe(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'in:popup,footer'],
            'website' => ['nullable', 'max:0'],
        ], [
            'website.max' => __('Something went wrong. Please try again.'),
        ]);

        $message = __('Thank you! Please check your inbox for our welcome email.');

        $alreadySubscribed = Subscriber::query()->active()->where('email', mb_strtolower(trim($data['email'])))->exists();

        if (! $alreadySubscribed) {
            $subscriber = Subscriber::subscribe($data['email'], [
                'name' => $data['name'] ?? null,
                'locale' => app()->getLocale(),
                'source' => $data['source'] ?? 'popup',
                'ip_address' => $request->ip(),
            ]);

            static::welcome($subscriber);
        } else {
            $message = __('You are already subscribed. Thank you!');
        }

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('newsletter_status', $message);
    }

    /**
     * The welcome email and the Brevo list, after the visitor has their answer. A mail or
     * Brevo problem never shows the visitor an error: the subscriber is already saved.
     */
    public static function welcome(Subscriber $subscriber): void
    {
        defer(function () use ($subscriber): void {
            rescue(fn () => Mail::to($subscriber->email, $subscriber->name)->locale($subscriber->locale)->send(new NewsletterWelcome($subscriber)));

            if (Brevo::isConfigured()) {
                rescue(fn () => app(Brevo::class)->syncContact($subscriber));
            }
        });
    }

    public function confirmUnsubscribe(Subscriber $subscriber): View
    {
        return view('newsletter.unsubscribe', [
            'subscriber' => $subscriber,
            'done' => ! $subscriber->isActive(),
        ]);
    }

    /**
     * Unsubscribes from the page's button, or straight from the mail app ("one-click").
     */
    public function unsubscribe(Request $request, Subscriber $subscriber): View|Response
    {
        $subscriber->unsubscribe();

        if (Brevo::isConfigured()) {
            rescue(fn () => app(Brevo::class)->removeContact($subscriber));
        }

        if ($request->has('List-Unsubscribe')) {
            return response(__('You have been unsubscribed.'));
        }

        return view('newsletter.unsubscribe', ['subscriber' => $subscriber, 'done' => true]);
    }
}

<?php

namespace App\Mail;

use App\Models\Setting;
use App\Models\Tour;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The single-use link that opens a traveller's wishlist. Deliberately not queued: the
 * visitor is waiting for it, and it must not depend on a queue worker running.
 */
class WishlistSignInLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $name, public string $url, public int $lifetimeMinutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Your Serengeti Kingdom Adventures wishlist'),
        );
    }

    public function content(): Content
    {
        $heroTour = Tour::query()
            ->where('is_published', true)
            ->where('type', 'safari')
            ->whereHas('media', fn ($query) => $query->where('collection_name', 'featured_image'))
            ->orderBy('id')
            ->first();

        return new Content(
            view: 'emails.wishlist-sign-in',
            with: [
                'logoUrl' => Setting::logoUrl(),
                'heroImage' => $heroTour?->getFirstMediaUrl('featured_image', 'email'),
            ],
        );
    }
}

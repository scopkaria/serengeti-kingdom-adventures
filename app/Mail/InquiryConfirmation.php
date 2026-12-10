<?php

namespace App\Mail;

use App\Models\Inquiry;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to the traveller when they send a trip request: what they asked for and what
 * happens next, in the language of the page they used. Not queued, like the staff alert.
 */
class InquiryConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Inquiry $inquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('We have your trip request, :name', ['name' => $this->firstName()]),
            replyTo: array_filter([Setting::get('contact_email')]),
        );
    }

    public function content(): Content
    {
        $tour = $this->inquiry->tour;

        return new Content(
            view: 'emails.inquiry-confirmation',
            with: [
                'firstName' => $this->firstName(),
                'heroImage' => $tour?->getFirstMediaUrl('featured_image', 'email')
                    ?: Setting::branding()->getFirstMediaUrl('home_hero', 'email') ?: null,
                'locale' => app()->getLocale(),
            ],
        );
    }

    protected function firstName(): string
    {
        return strtok(trim($this->inquiry->full_name), ' ') ?: $this->inquiry->full_name;
    }
}

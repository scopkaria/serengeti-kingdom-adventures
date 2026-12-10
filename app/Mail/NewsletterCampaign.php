<?php

namespace App\Mail;

use App\Models\EmailCampaign;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * One campaign email (an offer, or a new blog post) to one subscriber, in their language.
 * Queued: a campaign is many emails, sent by the queue worker in the background.
 */
class NewsletterCampaign extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @var array{subject: string, preheader: ?string, heading: string, body: string, image: ?string, button_text: ?string, button_url: ?string}|null
     */
    protected ?array $resolvedContent = null;

    /**
     * Set for the Brevo copy of a campaign: Brevo fills in each contact's own unsubscribe link.
     */
    public ?string $unsubscribePlaceholder = null;

    public function __construct(public EmailCampaign $campaign, public ?Subscriber $subscriber = null) {}

    public function forBrevo(): static
    {
        $this->unsubscribePlaceholder = '{{ unsubscribe }}';

        return $this;
    }

    /**
     * @return array{subject: string, preheader: ?string, heading: string, body: string, image: ?string, button_text: ?string, button_url: ?string}
     */
    protected function campaignContent(): array
    {
        return $this->resolvedContent ??= $this->campaign->contentFor(app()->getLocale());
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->campaignContent()['subject'],
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: $this->subscriber ? [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ] : []);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter-campaign',
            with: [
                'content' => $this->campaignContent(),
                'unsubscribeUrl' => $this->unsubscribePlaceholder ?? $this->subscriber?->unsubscribeUrl(),
            ],
        );
    }
}

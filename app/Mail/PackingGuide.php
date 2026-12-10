<?php

namespace App\Mail;

use App\Models\Subscriber;
use App\Support\PackingList;
use App\Support\SiteImages;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * The free Mountain Packing Guide: the PDF attached, and a download link in case the
 * attachment is blocked.
 */
class PackingGuide extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Subscriber $subscriber, public ?string $downloadUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Your Mountain Packing Guide'),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.packing-guide',
            with: [
                'heroImage' => SiteImages::url('packing_list_hero', 'email') ?: null,
                'locale' => app()->getLocale(),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $path = PackingList::pdfPath();

        return $path ? [Attachment::fromStorageDisk('local', $path)->as(PackingList::PDF_NAME)->withMime('application/pdf')] : [];
    }
}

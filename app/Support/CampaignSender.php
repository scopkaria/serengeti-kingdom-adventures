<?php

namespace App\Support;

use App\Mail\NewsletterCampaign;
use App\Models\BlogPost;
use App\Models\EmailCampaign;
use App\Models\Setting;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends email campaigns to the subscribers: through Brevo (as a Brevo campaign to the
 * Brevo list) when that is chosen in Marketing → Email Marketing, otherwise by the site
 * itself, one email per subscriber in their own language, queued for the queue worker.
 */
class CampaignSender
{
    public function __construct(protected Brevo $brevo) {}

    /**
     * "brevo" or "website". Campaigns for one language only always go from the website,
     * since the Brevo list holds every language.
     */
    public static function channelFor(EmailCampaign $campaign): string
    {
        return Setting::get('newsletter_send_via') === 'brevo' && Brevo::isConfigured() && blank($campaign->locale) ? 'brevo' : 'website';
    }

    public function send(EmailCampaign $campaign): void
    {
        if ($campaign->isSent()) {
            return;
        }

        $channel = static::channelFor($campaign);
        $campaign->update(['status' => 'sending', 'sent_via' => $channel, 'error' => null]);

        try {
            $channel === 'brevo' ? $this->sendThroughBrevo($campaign) : $this->sendFromWebsite($campaign);
        } catch (Throwable $exception) {
            report($exception);
            $campaign->update(['status' => 'failed', 'error' => mb_substr($exception->getMessage(), 0, 2000)]);
        }
    }

    /**
     * A copy of the campaign to one address (to check it before sending), in a language.
     */
    public function sendTest(EmailCampaign $campaign, string $email, string $locale): void
    {
        Mail::to($email)->locale($locale)->send(new NewsletterCampaign($campaign));
    }

    protected function sendFromWebsite(EmailCampaign $campaign): void
    {
        $count = 0;

        $campaign->recipients()->chunkById(200, function ($subscribers) use ($campaign, &$count): void {
            foreach ($subscribers as $subscriber) {
                /** @var Subscriber $subscriber */
                Mail::to($subscriber->email, $subscriber->name)
                    ->locale($subscriber->locale ?: Locales::default())
                    ->queue(new NewsletterCampaign($campaign, $subscriber));
                $count++;
            }
        });

        $campaign->update(['status' => 'sent', 'sent_at' => now(), 'recipients_count' => $count]);
    }

    protected function sendThroughBrevo(EmailCampaign $campaign): void
    {
        $locale = Locales::default();
        $content = $campaign->contentFor($locale);
        $html = (new NewsletterCampaign($campaign))->forBrevo()->locale($locale)->render();

        $brevoId = $this->brevo->sendCampaign(
            name: $content['subject'].' ('.now()->format('j M Y').')',
            subject: $content['subject'],
            html: $html,
            previewText: $content['preheader'],
        );

        $campaign->update([
            'status' => 'sent',
            'sent_at' => now(),
            'brevo_campaign_id' => $brevoId,
            'recipients_count' => Subscriber::query()->active()->count(),
        ]);
    }

    /**
     * Emails the subscribers about a newly published blog post, once. Posts published with
     * the setting off, or before anyone subscribed, are marked as done and never sent later.
     */
    public function announce(BlogPost $post): ?EmailCampaign
    {
        if (! $post->is_published || $post->subscribers_notified_at !== null || $post->published_at?->isFuture()) {
            return null;
        }

        $post->forceFill(['subscribers_notified_at' => now()])->saveQuietly();

        $enabled = filter_var(Setting::get('newsletter_blog_emails', true), FILTER_VALIDATE_BOOL);
        $hasAudience = Subscriber::query()->active()->exists() || (Setting::get('newsletter_send_via') === 'brevo' && Brevo::isConfigured());

        if (! $enabled || ! $hasAudience) {
            return null;
        }

        $campaign = EmailCampaign::create([
            'subject' => __('New on our blog: :title', ['title' => $post->getTranslation('title', Locales::default())]),
            'heading' => $post->getTranslation('title', Locales::default()),
            'blog_post_id' => $post->id,
        ]);

        $this->send($campaign);

        return $campaign;
    }
}

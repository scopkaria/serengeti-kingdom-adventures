<?php

namespace Tests\Feature;

use App\Mail\NewsletterCampaign;
use App\Models\BlogPost;
use App\Models\EmailCampaign;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Support\CampaignSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailCampaignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Http::preventStrayRequests();
    }

    protected function publishPost(): BlogPost
    {
        return BlogPost::create([
            'title' => ['en' => 'Calving Season in Ndutu', 'fr' => 'La saison des naissances à Ndutu'],
            'excerpt' => ['en' => 'Thousands of wildebeest calves are born each day.', 'fr' => 'Des milliers de gnous naissent chaque jour.'],
            'body' => ['en' => '<p>Story</p>', 'fr' => '<p>Récit</p>'],
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    public function test_publishing_a_blog_post_emails_each_active_subscriber_once_in_their_language(): void
    {
        $english = Subscriber::factory()->create(['locale' => 'en']);
        $french = Subscriber::factory()->create(['locale' => 'fr']);
        $gone = Subscriber::factory()->unsubscribed()->create();

        $post = $this->publishPost();

        Mail::assertQueued(NewsletterCampaign::class, 2);
        Mail::assertQueued(NewsletterCampaign::class, fn (NewsletterCampaign $mail) => $mail->hasTo($english->email) && $mail->locale === 'en');
        Mail::assertQueued(NewsletterCampaign::class, fn (NewsletterCampaign $mail) => $mail->hasTo($french->email) && $mail->locale === 'fr');
        Mail::assertNotQueued(NewsletterCampaign::class, fn (NewsletterCampaign $mail) => $mail->hasTo($gone->email));

        $campaign = EmailCampaign::sole();
        $this->assertSame([$post->id, 'sent', 2], [$campaign->blog_post_id, $campaign->status, $campaign->recipients_count]);
        $this->assertNotNull($post->fresh()->subscribers_notified_at);

        // Saving the post again does not send it again.
        $post->update(['author_name' => 'Editor']);
        $this->assertSame(1, EmailCampaign::count());
    }

    public function test_the_blog_post_email_is_the_post_in_the_readers_language(): void
    {
        $subscriber = Subscriber::factory()->create(['locale' => 'fr']);
        $post = $this->publishPost();

        $html = (new NewsletterCampaign(EmailCampaign::sole(), $subscriber))->locale('fr')->render();

        $this->assertStringContainsString('La saison des naissances à Ndutu', $html);
        $this->assertStringContainsString('Lire le récit', $html);
        $this->assertStringContainsString(route('blog.show', ['locale' => 'fr', 'blogPost' => $post->slug]), $html);
        $this->assertStringContainsString(e($subscriber->unsubscribeUrl()), $html);
    }

    public function test_drafts_scheduled_posts_and_a_switched_off_setting_send_nothing(): void
    {
        Subscriber::factory()->create();

        BlogPost::create(['title' => 'Draft', 'body' => 'Body', 'is_published' => false]);
        $scheduled = BlogPost::create(['title' => 'Later', 'body' => 'Body', 'is_published' => true, 'published_at' => now()->addDay()]);
        Mail::assertNothingQueued();

        // The scheduled post goes out once its date arrives.
        $this->travel(2)->days();
        $this->artisan('newsletter:announce-posts')->assertSuccessful();
        Mail::assertQueued(NewsletterCampaign::class, 1);
        $this->assertNotNull($scheduled->fresh()->subscribers_notified_at);

        Setting::set('newsletter_blog_emails', '0');
        $post = $this->publishPost();
        Mail::assertQueued(NewsletterCampaign::class, 1);
        $this->assertNotNull($post->fresh()->subscribers_notified_at);
    }

    public function test_a_campaign_for_one_language_only_goes_to_that_language(): void
    {
        Subscriber::factory()->create(['locale' => 'en']);
        $german = Subscriber::factory()->create(['locale' => 'de']);
        $campaign = EmailCampaign::factory()->create(['locale' => 'de', 'button_url' => '/destinations/southern-serengeti']);

        app(CampaignSender::class)->send($campaign);

        Mail::assertQueued(NewsletterCampaign::class, 1);
        Mail::assertQueued(NewsletterCampaign::class, fn (NewsletterCampaign $mail) => $mail->hasTo($german->email));
        $this->assertSame(url('/de/destinations/southern-serengeti'), $campaign->contentFor('de')['button_url']);

        // A sent campaign is never sent twice.
        app(CampaignSender::class)->send($campaign->fresh());
        Mail::assertQueued(NewsletterCampaign::class, 1);
    }

    public function test_campaigns_can_be_sent_through_brevo_with_brevos_unsubscribe_link(): void
    {
        Setting::set('brevo_api_key', Crypt::encryptString('xkeysib-test'));
        Setting::set('brevo_list_id', '3');
        Setting::set('newsletter_send_via', 'brevo');
        Http::fake([
            'api.brevo.com/v3/emailCampaigns' => Http::response(['id' => 41], 201),
            'api.brevo.com/v3/emailCampaigns/41/sendNow' => Http::response(null, 204),
        ]);

        $campaign = EmailCampaign::factory()->create(['subject' => 'Ndutu in February']);
        app(CampaignSender::class)->send($campaign);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.brevo.com/v3/emailCampaigns'
            && $request['subject'] === 'Ndutu in February'
            && $request['recipients'] === ['listIds' => [3]]
            && str_contains($request['htmlContent'], 'href="{{ unsubscribe }}"'));
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.brevo.com/v3/emailCampaigns/41/sendNow');
        Mail::assertNothingQueued();

        $campaign->refresh();
        $this->assertSame(['sent', 'brevo', '41'], [$campaign->status, $campaign->sent_via, (string) $campaign->brevo_campaign_id]);
    }

    public function test_a_brevo_error_marks_the_campaign_as_failed(): void
    {
        Setting::set('brevo_api_key', Crypt::encryptString('xkeysib-bad'));
        Setting::set('brevo_list_id', '3');
        Setting::set('newsletter_send_via', 'brevo');
        Http::fake(['api.brevo.com/*' => Http::response(['message' => 'Key not found'], 401)]);

        $campaign = EmailCampaign::factory()->create();
        app(CampaignSender::class)->send($campaign);

        $this->assertSame('failed', $campaign->fresh()->status);
        $this->assertStringContainsString('Key not found', $campaign->fresh()->error);
    }
}

<?php

namespace Tests\Feature;

use App\Mail\InquiryConfirmation;
use App\Mail\NewInquiryReceived;
use App\Mail\NewsletterWelcome;
use App\Models\Setting;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Http::preventStrayRequests();
        $this->withoutDefer();
    }

    public function test_a_visitor_subscribes_in_their_language_and_gets_the_welcome_email(): void
    {
        $this->postJson('/fr/newsletter', ['name' => 'Amélie Durand', 'email' => ' Amelie@Example.com ', 'source' => 'popup'])
            ->assertOk()
            ->assertJson(['message' => 'Merci ! Consultez votre boîte de réception pour notre e-mail de bienvenue.']);

        $subscriber = Subscriber::sole();
        $this->assertSame('amelie@example.com', $subscriber->email);
        $this->assertSame('Amélie Durand', $subscriber->name);
        $this->assertSame('fr', $subscriber->locale);
        $this->assertSame('popup', $subscriber->source);
        $this->assertTrue($subscriber->isActive());

        Mail::assertSent(NewsletterWelcome::class, fn (NewsletterWelcome $mail) => $mail->hasTo('amelie@example.com') && $mail->locale === 'fr');
    }

    public function test_robots_that_fill_the_hidden_field_are_turned_away(): void
    {
        $this->postJson('/en/newsletter', ['email' => 'bot@example.com', 'website' => 'http://spam.example'])
            ->assertUnprocessable();

        $this->assertDatabaseCount('subscribers', 0);
        Mail::assertNothingSent();
    }

    public function test_subscribing_twice_does_not_send_a_second_welcome(): void
    {
        Subscriber::factory()->create(['email' => 'jane@example.com']);

        $this->postJson('/en/newsletter', ['email' => 'jane@example.com'])
            ->assertOk()
            ->assertJson(['message' => 'You are already subscribed. Thank you!']);

        $this->assertDatabaseCount('subscribers', 1);
        Mail::assertNothingSent();
    }

    public function test_someone_who_unsubscribed_can_subscribe_again(): void
    {
        $subscriber = Subscriber::factory()->unsubscribed()->create(['email' => 'jane@example.com']);

        $this->postJson('/en/newsletter', ['email' => 'jane@example.com'])->assertOk();

        $this->assertTrue($subscriber->fresh()->isActive());
        Mail::assertSent(NewsletterWelcome::class);
    }

    public function test_the_signed_link_asks_first_and_then_unsubscribes(): void
    {
        $subscriber = Subscriber::factory()->create(['locale' => 'de']);
        $url = $subscriber->unsubscribeUrl();

        $this->assertStringContainsString('/de/newsletter/unsubscribe/', $url);

        $this->get($url)->assertOk()->assertSee('Newsletter abbestellen?');
        $this->assertTrue($subscriber->fresh()->isActive());

        $this->post($url)->assertOk()->assertSee('Sie haben sich abgemeldet');
        $this->assertFalse($subscriber->fresh()->isActive());
    }

    public function test_mail_apps_can_unsubscribe_in_one_click_but_not_without_the_signature(): void
    {
        $subscriber = Subscriber::factory()->create();

        $this->post("/en/newsletter/unsubscribe/{$subscriber->id}", ['List-Unsubscribe' => 'One-Click'])->assertForbidden();
        $this->assertTrue($subscriber->fresh()->isActive());

        $this->post($subscriber->unsubscribeUrl(), ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->assertFalse($subscriber->fresh()->isActive());
    }

    public function test_new_subscribers_are_added_to_the_brevo_list_when_brevo_is_connected(): void
    {
        Setting::set('brevo_api_key', Crypt::encryptString('xkeysib-test'));
        Setting::set('brevo_list_id', '7');
        Http::fake(['api.brevo.com/v3/contacts' => Http::response(['id' => 1], 201)]);

        $this->postJson('/en/newsletter', ['name' => 'Jane Mwangi', 'email' => 'jane@example.com'])->assertOk();

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.brevo.com/v3/contacts'
            && $request->hasHeader('api-key', 'xkeysib-test')
            && $request['email'] === 'jane@example.com'
            && $request['attributes'] === ['FIRSTNAME' => 'Jane', 'LASTNAME' => 'Mwangi']
            && $request['listIds'] === [7]
            && $request['updateEnabled'] === true);
        $this->assertNotNull(Subscriber::sole()->brevo_synced_at);
    }

    public function test_a_trip_request_confirms_to_the_traveller_and_can_subscribe_them(): void
    {
        $this->post(route('inquiries.store'), [
            'full_name' => 'Lukas Becker',
            'email' => 'lukas@example.com',
            'traveler_count' => 2,
            'locale' => 'de',
            'wants_newsletter' => '1',
        ])->assertRedirect();

        Mail::assertSent(NewInquiryReceived::class);
        Mail::assertSent(InquiryConfirmation::class, fn (InquiryConfirmation $mail) => $mail->hasTo('lukas@example.com') && $mail->locale === 'de');

        $subscriber = Subscriber::sole();
        $this->assertSame(['lukas@example.com', 'de', 'trip_request'], [$subscriber->email, $subscriber->locale, $subscriber->source]);
        Mail::assertSent(NewsletterWelcome::class);
    }

    public function test_a_trip_request_without_the_box_ticked_does_not_subscribe(): void
    {
        $this->post(route('inquiries.store'), ['full_name' => 'Lukas Becker', 'email' => 'lukas@example.com'])->assertRedirect();

        $this->assertDatabaseCount('subscribers', 0);
        Mail::assertSent(InquiryConfirmation::class, fn (InquiryConfirmation $mail) => $mail->locale === 'en');
    }

    public function test_the_footer_form_and_popup_are_on_every_page_and_the_popup_can_be_turned_off(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('data-newsletter-popup', false)
            ->assertSee('Stories from the wild, in your inbox')
            ->assertSee('action="'.url('/en/newsletter').'"', false)
            ->assertSee('name="website"', false);

        $this->get('/es/tours')->assertOk()->assertSee('action="'.url('/es/newsletter').'"', false);

        Setting::set('newsletter_popup_enabled', '0');

        $this->get('/en')
            ->assertOk()
            ->assertDontSee('data-newsletter-popup', false)
            ->assertSee('value="footer"', false);
    }
}

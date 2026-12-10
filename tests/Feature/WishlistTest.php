<?php

namespace Tests\Feature;

use App\Filament\Resources\Travellers\Pages\ListTravellers;
use App\Mail\NewInquiryReceived;
use App\Mail\WishlistSignInLink;
use App\Models\Inquiry;
use App\Models\Tour;
use App\Models\Traveller;
use App\Models\TravellerLoginToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_requesting_a_link_emails_a_single_use_link_and_stores_only_its_hash(): void
    {
        $tour = Tour::factory()->create();

        $this->post('/en/wishlist/sign-in', ['name' => 'Amina Ally', 'email' => 'Amina@Example.com', 'wants_updates' => '1', 'tour_id' => $tour->id])
            ->assertRedirect('/en/wishlist')
            ->assertSessionHas('link_sent');

        $url = null;
        Mail::assertSent(WishlistSignInLink::class, function (WishlistSignInLink $mail) use (&$url) {
            $url = $mail->url;

            return $mail->hasTo('Amina@Example.com');
        });

        $token = basename($url);
        $login = TravellerLoginToken::sole();
        $this->assertSame(64, strlen($token));
        $this->assertSame(hash('sha256', $token), $login->token_hash);
        $this->assertNotSame($token, $login->token_hash);
        $this->assertSame('amina@example.com', $login->email);
        $this->assertSame(0, Traveller::count(), 'No account exists until the link is confirmed.');
    }

    public function test_opening_the_link_does_not_use_it_but_confirming_signs_in_once(): void
    {
        $tour = Tour::factory()->create();
        $token = TravellerLoginToken::issue('amina@example.com', 'Amina Ally', 'en', true, $tour->id);

        // Email link scanners only GET the page, which must not use up the link.
        $this->get("/en/wishlist/sign-in/{$token}")->assertOk()->assertSee('Open My Wishlist');
        $this->assertNull(TravellerLoginToken::sole()->used_at);

        $this->post("/en/wishlist/sign-in/{$token}")->assertRedirect('/en/wishlist');

        $traveller = Traveller::sole();
        $this->assertAuthenticatedAs($traveller, 'traveller');
        $this->assertGuest('web');
        $this->assertNotNull($traveller->email_verified_at);
        $this->assertTrue($traveller->wants_updates);
        $this->assertTrue($traveller->wishlist->contains($tour));

        $this->post('/en/wishlist/sign-out');
        $this->post("/en/wishlist/sign-in/{$token}")->assertSessionHasErrors('link');
        $this->assertGuest('traveller');
    }

    public function test_expired_links_are_rejected(): void
    {
        $token = TravellerLoginToken::issue('amina@example.com', 'Amina', 'en', false, null);
        $this->travel(TravellerLoginToken::LIFETIME_MINUTES + 1)->minutes();

        $this->get("/en/wishlist/sign-in/{$token}")->assertOk()->assertSee('This link has expired');
        $this->post("/en/wishlist/sign-in/{$token}")->assertSessionHasErrors('link');
        $this->assertSame(0, Traveller::count());
    }

    public function test_a_mail_server_failure_shows_a_message_instead_of_an_error_page(): void
    {
        Mail::shouldReceive('to->locale->send')->andThrow(new \RuntimeException('SMTP connection refused'));

        $this->from('/en/wishlist')
            ->post('/en/wishlist/sign-in', ['name' => 'Amina', 'email' => 'amina@example.com'])
            ->assertRedirect('/en/wishlist')
            ->assertSessionHasErrors('email');

        $this->assertSame(0, TravellerLoginToken::count(), 'A link that was never delivered is not kept.');
    }

    public function test_bots_filling_the_hidden_field_get_no_email(): void
    {
        $this->post('/en/wishlist/sign-in', ['name' => 'Bot', 'email' => 'bot@example.com', 'website' => 'https://spam.example'])
            ->assertRedirect('/en/wishlist');

        Mail::assertNothingSent();
        $this->assertSame(0, TravellerLoginToken::count());
    }

    public function test_link_requests_are_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/en/wishlist/sign-in', ['name' => 'Amina', 'email' => 'amina@example.com'])->assertRedirect();
        }

        $this->post('/en/wishlist/sign-in', ['name' => 'Amina', 'email' => 'amina@example.com'])->assertStatus(429);
    }

    public function test_saving_a_trip_requires_signing_in(): void
    {
        $tour = Tour::factory()->create();

        $this->postJson("/en/wishlist/tours/{$tour->id}")
            ->assertUnauthorized()
            ->assertJson(['signInUrl' => route('wishlist.show', ['add' => $tour->id])]);
    }

    public function test_a_traveller_can_save_and_remove_published_trips(): void
    {
        $traveller = Traveller::factory()->create();
        $tour = Tour::factory()->create();
        $draft = Tour::factory()->create(['is_published' => false]);

        $this->actingAs($traveller, 'traveller');

        $this->postJson("/en/wishlist/tours/{$tour->id}")->assertOk()->assertJson(['saved' => true, 'count' => 1]);
        $this->getJson('/en/wishlist/state')->assertJson(['signedIn' => true, 'tourIds' => [$tour->id]]);
        $this->postJson("/en/wishlist/tours/{$tour->id}")->assertOk()->assertJson(['saved' => false, 'count' => 0]);
        $this->postJson("/en/wishlist/tours/{$draft->id}")->assertNotFound();
    }

    public function test_wishlist_responses_are_never_cached(): void
    {
        $response = $this->getJson('/en/wishlist/state')->assertJson(['signedIn' => false, 'tourIds' => []]);

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('X-LiteSpeed-Cache-Control'));
        $this->assertNotEmpty($response->json('csrfToken'));
    }

    public function test_the_wishlist_page_lists_saved_trips(): void
    {
        $traveller = Traveller::factory()->create(['name' => 'Amina Ally']);
        $traveller->wishlist()->attach(Tour::factory()->create(['name' => 'Serengeti Migration Safari']));

        $this->actingAs($traveller, 'traveller')
            ->get('/en/wishlist')
            ->assertOk()
            ->assertSee('Amina&#039;s Wishlist', false)
            ->assertSee('Serengeti Migration Safari')
            ->assertSee('Request a Quote');
    }

    public function test_shared_links_show_the_trips_but_not_the_email_and_can_be_turned_off(): void
    {
        $traveller = Traveller::factory()->create(['name' => 'Amina Ally', 'email' => 'amina@example.com']);
        $traveller->wishlist()->attach(Tour::factory()->create(['name' => 'Kilimanjaro Machame Route']));

        $this->actingAs($traveller, 'traveller')->post('/en/wishlist/share')->assertRedirect();
        $token = $traveller->fresh()->share_token;
        $this->assertSame(48, strlen($token));

        $this->get("/en/wishlist/shared/{$token}")
            ->assertOk()
            ->assertSee('Kilimanjaro Machame Route')
            ->assertSee('Amina')
            ->assertDontSee('amina@example.com')
            ->assertDontSee('Ally');

        $this->delete('/en/wishlist/share')->assertRedirect();
        $this->get("/en/wishlist/shared/{$token}")->assertNotFound();
    }

    public function test_requesting_a_quote_sends_the_wishlist_to_the_team(): void
    {
        $traveller = Traveller::factory()->create(['name' => 'Amina Ally', 'email' => 'amina@example.com']);
        $traveller->wishlist()->attach(Tour::factory()->create(['name' => 'Zanzibar Beach Escape']));

        $this->actingAs($traveller, 'traveller')
            ->post('/en/wishlist/quote', ['traveler_count' => 2, 'preferred_travel_dates' => 'July 2027'])
            ->assertSessionHas('status');

        $inquiry = Inquiry::sole();
        $this->assertSame('amina@example.com', $inquiry->email);
        $this->assertStringContainsString('Zanzibar Beach Escape', $inquiry->message);
        Mail::assertSent(NewInquiryReceived::class);
    }

    public function test_a_traveller_can_delete_their_wishlist_and_details(): void
    {
        $traveller = Traveller::factory()->create();
        $traveller->wishlist()->attach(Tour::factory()->create());

        $this->actingAs($traveller, 'traveller')->delete('/en/wishlist')->assertRedirect('/en/wishlist');

        $this->assertSame(0, Traveller::count());
        $this->assertDatabaseCount('wishlist_items', 0);
        $this->assertGuest('traveller');
    }

    public function test_a_signed_in_traveller_cannot_reach_the_admin(): void
    {
        $this->actingAs(Traveller::factory()->create(), 'traveller')
            ->get('/admin')
            ->assertRedirect();
    }

    public function test_admins_see_travellers_and_their_saved_trips_and_deleting_clears_sign_in_links(): void
    {
        $traveller = Traveller::factory()->wantsUpdates()->create(['name' => 'Amina Ally', 'email' => 'amina@example.com']);
        $traveller->wishlist()->attach(Tour::factory()->create(['name' => 'Serengeti Migration Safari']));
        TravellerLoginToken::issue('amina@example.com', 'Amina Ally', 'en', false, null);

        $this->actingAs(User::factory()->create());

        Livewire::test(ListTravellers::class)
            ->assertCanSeeTableRecords([$traveller])
            ->assertSee('amina@example.com')
            ->assertSee('Serengeti Migration Safari')
            ->callTableAction('delete', $traveller);

        $this->assertSame(0, Traveller::count());
        $this->assertSame(0, TravellerLoginToken::count());
        $this->assertDatabaseCount('wishlist_items', 0);
    }

    public function test_actions_need_a_signed_in_traveller(): void
    {
        $this->post('/en/wishlist/quote')->assertForbidden();
        $this->post('/en/wishlist/share')->assertForbidden();
        $this->delete('/en/wishlist')->assertForbidden();
    }
}

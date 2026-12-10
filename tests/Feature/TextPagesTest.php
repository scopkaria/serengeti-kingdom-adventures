<?php

namespace Tests\Feature;

use App\Mail\NewInquiryReceived;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TextPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_terms_page_shows_numbered_sections_with_a_contents_list(): void
    {
        Page::create([
            'title' => 'Terms & Conditions',
            'slug' => 'terms-conditions',
            'is_published' => true,
            'body' => '<h2>1. Booking &amp; Reservations</h2><p>Bookings must be confirmed in writing.</p><h2>2. Cancellation Policy</h2><p>Charges apply.</p>',
        ]);

        $this->get('/en/terms-conditions')
            ->assertOk()
            ->assertSee('On this page')
            ->assertSee('href="#booking-reservations"', false)
            ->assertSee('id="cancellation-policy"', false)
            ->assertSee('Last updated');
    }

    public function test_faq_page_renders_searchable_categories_and_faq_structured_data(): void
    {
        Page::create([
            'title' => 'Frequently Asked Questions',
            'slug' => 'frequently-asked-questions',
            'is_published' => true,
            'body' => '<h2>A. Booking (1–3)</h2>'
                .'<details><summary>How do I book?</summary><p>By email.</p></details>'
                .'<details><summary>Can I customise?</summary><p>Yes.</p></details>'
                .'<details><summary>Is a deposit needed?</summary><p>Yes, 30%.</p></details>',
        ]);

        $this->get('/en/frequently-asked-questions')
            ->assertOk()
            ->assertSee('id="faq-search"', false)
            ->assertSee('How do I book?')
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_plan_safari_form_sends_trip_types_with_the_inquiry(): void
    {
        Mail::fake();

        $this->get(route('plan-safari'))
            ->assertOk()
            ->assertSee('name="safari_type"', false)
            ->assertSee('Great Migration');

        $this->post(route('inquiries.store'), [
            'full_name' => 'Test Traveller',
            'email' => 'traveller@example.com',
            'safari_type' => 'Great Migration, Zanzibar Beach',
            'traveler_count' => 2,
        ])->assertRedirect();

        $this->assertDatabaseHas('inquiries', ['email' => 'traveller@example.com', 'safari_type' => 'Great Migration, Zanzibar Beach']);
        Mail::assertSent(NewInquiryReceived::class);
    }
}

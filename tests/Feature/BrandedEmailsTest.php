<?php

namespace Tests\Feature;

use App\Mail\InquiryConfirmation;
use App\Mail\NewsletterWelcome;
use App\Mail\WishlistSignInLink;
use App\Models\Inquiry;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandedEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function assertBranded(string $html): void
    {
        $this->assertStringContainsString("'Cormorant Garamond',Georgia", $html);
        $this->assertStringContainsString("'Montserrat',Helvetica", $html);
        $this->assertStringContainsString('#a5522a', $html);
        $this->assertStringContainsString('Serengeti Kingdom Adventures Ltd', $html);
    }

    public function test_the_trip_request_confirmation_is_branded_and_in_the_travellers_language(): void
    {
        $inquiry = Inquiry::create(['full_name' => 'Amélie Durand', 'email' => 'amelie@example.com', 'traveler_count' => 2, 'estimated_total' => 4400]);

        $mail = (new InquiryConfirmation($inquiry))->locale('fr');
        $html = $mail->render();

        $this->assertBranded($html);
        $this->assertStringContainsString('Merci, Amélie', $html);
        $this->assertStringContainsString('$4,400', $html);
        $this->assertStringContainsString(url('/fr/tours'), $html);
        $mail->assertHasSubject('Nous avons bien reçu votre demande de voyage, Amélie');
    }

    public function test_the_newsletter_welcome_is_branded_with_an_unsubscribe_link(): void
    {
        $subscriber = Subscriber::factory()->create(['name' => 'Jane Mwangi', 'locale' => 'en']);

        $mail = new NewsletterWelcome($subscriber);
        $html = $mail->render();

        $this->assertBranded($html);
        $this->assertStringContainsString('Karibu, Jane!', $html);
        $this->assertStringContainsString(e($subscriber->unsubscribeUrl()), $html);
        $mail->assertHasSubject('Welcome to Serengeti Kingdom Adventures');
    }

    public function test_the_wishlist_link_uses_the_same_branding(): void
    {
        $html = (new WishlistSignInLink('Jane', 'https://example.com/link', 30))->render();

        $this->assertBranded($html);
        $this->assertStringContainsString('Hello Jane,', $html);
        $this->assertStringContainsString('https://example.com/link', $html);
    }
}

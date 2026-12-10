<?php

namespace Tests\Feature;

use App\Mail\NewInquiryReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_inquiry_can_be_submitted_and_notifies_staff(): void
    {
        Mail::fake();

        $response = $this->post(route('inquiries.store'), [
            'full_name' => 'Test Traveler',
            'email' => 'traveler@example.com',
            'message' => 'Interested in a 7 day safari.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('inquiries', ['email' => 'traveler@example.com']);
        Mail::assertSent(NewInquiryReceived::class);
    }

    public function test_inquiry_requires_name_and_email(): void
    {
        $response = $this->post(route('inquiries.store'), []);

        $response->assertSessionHasErrors(['full_name', 'email']);
    }
}

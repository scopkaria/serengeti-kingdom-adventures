<?php

namespace Tests\Unit;

use App\Support\PageDocument;
use PHPUnit\Framework\TestCase;

class PageDocumentTest extends TestCase
{
    public function test_legal_text_with_sentences_marked_as_headings_becomes_numbered_sections_with_lists(): void
    {
        $document = PageDocument::fromHtml(
            '<h2>Terms &amp; Conditions – Serengeti Kingdom Adventures</h2><p>Welcome to Serengeti Kingdom Adventures.</p>'
            .'<h2>1. Booking &amp; Reservations</h2><h2>All bookings must be confirmed in writing.</h2><h2>A deposit of 30% is required.</h2><p>We may cancel unpaid bookings.</p>'
            .'<h2>2. Cancellation Policy</h2><h2>Cancellation charges:</h2><p>60+ days: deposit forfeited.</p>',
            'Terms & Conditions',
        );

        $this->assertStringContainsString('Welcome to Serengeti Kingdom Adventures.', $document->intro);
        $this->assertCount(2, $document->sections);
        $this->assertSame(['1', 'Booking & Reservations'], [$document->sections[0]['number'], $document->sections[0]['title']]);
        $this->assertStringContainsString('<li>All bookings must be confirmed in writing.</li><li>A deposit of 30% is required.</li></ul><p>We may cancel unpaid bookings.</p>', $document->sections[0]['html']);
        $this->assertStringContainsString('<strong>Cancellation charges:</strong>', $document->sections[1]['html']);
    }

    public function test_guide_blocks_in_details_become_titled_sections(): void
    {
        $document = PageDocument::fromHtml(
            '<section>Essential travel guidance. <details><h2>Entry Requirements</h2> Most travelers need a visa. <ul><li>Apply online</li></ul></details>'
            .'<details><h2>Tipping</h2> Tipping is appreciated.</details></section>',
            'Travel Information',
        );

        $this->assertStringContainsString('Essential travel guidance.', $document->intro);
        $this->assertSame(['Entry Requirements', 'Tipping'], array_column($document->sections, 'title'));
        $this->assertStringContainsString('<p>Most travelers need a visa.</p><ul>', $document->sections[0]['html']);
    }

    public function test_faq_questions_are_grouped_into_categories(): void
    {
        $document = PageDocument::fromHtml(
            '<p>Serengeti Kingdom Adventures – Frequently Asked Questions (FAQs)<br>A. Booking &amp; Reservations (1–2)</p>'
            .'<details><summary>How do I book?</summary><p>By email.</p></details>'
            .'<details><summary>Can I customise?</summary><p>Yes.</p></details>'
            .'<h2>B. Payments &amp; Pricing (3–3)</h2>'
            .'<details><summary>Which cards do you accept?</summary><p>Visa and Mastercard.</p></details>',
            'Frequently Asked Questions',
        );

        $this->assertTrue($document->isFaq());
        $this->assertSame(['Booking & Reservations', 'Payments & Pricing'], array_column($document->faqCategories, 'title'));
        $this->assertSame('How do I book?', $document->faqCategories[0]['items'][0]['question']);
        $this->assertSame('<p>By email.</p>', $document->faqCategories[0]['items'][0]['answer']);
        $this->assertCount(3, $document->allQuestions());
    }

    public function test_clean_editor_content_keeps_its_headings(): void
    {
        $document = PageDocument::fromHtml('<p>Intro</p><h2>Getting Here</h2><p>Fly to JRO.</p>', 'Contact');

        $this->assertSame(['Getting Here'], array_column($document->sections, 'title'));
    }
}

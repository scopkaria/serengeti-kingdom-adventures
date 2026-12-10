<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CookieConsentTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_banner_is_on_every_page_but_hidden_until_the_script_checks_for_a_choice(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="cookie-consent"', false)
            ->assertSee('data-consent-accept', false)
            ->assertSee('data-consent-reject', false)
            ->assertSee(route('pages.show', 'privacy-policy'), false)
            ->assertSee('data-consent-open', false);
    }

    public function test_the_preferences_window_has_a_switch_for_each_kind_of_cookie(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-consent-banner', false)
            ->assertSee('data-consent-preferences', false)
            ->assertSee('data-consent-modal', false)
            ->assertSee('data-consent-save', false)
            ->assertSeeInOrder(['Necessary', 'Always active', 'Functional', 'Analytics', 'Advertising'])
            ->assertSee('data-consent-category="functional"', false)
            ->assertSee('data-consent-category="analytics"', false)
            ->assertSee('data-consent-category="marketing"', false);
    }

    public function test_no_tracking_script_is_in_the_page_before_consent(): void
    {
        Setting::set('ga4_measurement_id', 'G-TEST12345');
        Setting::set('meta_pixel_id', '123456789012');

        $this->get(route('home'))
            ->assertSee("gtag('consent','default'", false)
            ->assertSee("analytics_storage:'denied'", false)
            ->assertSee('&quot;ga4&quot;:&quot;G-TEST12345&quot;', false)
            ->assertDontSee('googletagmanager.com/gtag/js', false)
            ->assertDontSee('connect.facebook.net', false);
    }

    public function test_without_tracking_ids_there_is_no_consent_mode_script(): void
    {
        $this->get(route('home'))->assertDontSee("gtag('consent'", false);
    }

    public function test_the_banner_can_be_switched_off(): void
    {
        Setting::set('consent_enabled', '0');

        $this->get(route('home'))->assertDontSee('id="cookie-consent"', false);
    }

    public function test_the_banner_text_is_translated_and_editable(): void
    {
        $this->get(route('home', ['locale' => 'fr']))->assertSee('Ce site utilise des cookies')->assertSee('Accepter')->assertSee('Préférences de confidentialité');

        Setting::set('consent_message', 'We only use cookies you agree to.');

        $this->get(route('home'))->assertSee('We only use cookies you agree to.');
    }

    public function test_the_cookies_read_by_scripts_are_not_encrypted(): void
    {
        $cookies = app(EncryptCookies::class);

        $this->assertTrue($cookies->isDisabled('es_consent'));
        $this->assertTrue($cookies->isDisabled('es_admin'));
    }
}

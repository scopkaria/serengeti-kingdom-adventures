<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SocialLinksTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<string, string> network => example URL
     */
    protected array $links = [
        'facebook' => 'https://www.facebook.com/serengetikingdomadventures',
        'instagram' => 'https://www.instagram.com/serengetikingdom',
        'linkedin' => 'https://www.linkedin.com/company/serengeti-kingdom-adventures',
        'tripadvisor' => 'https://www.tripadvisor.com/serengeti-kingdom-adventures',
        'google' => 'https://share.google/serengeti-kingdom',
    ];

    protected function setLinks(): void
    {
        foreach ($this->links as $network => $url) {
            Setting::set($network.'_url', $url);
        }
    }

    public function test_no_social_icons_show_until_links_are_set(): void
    {
        $this->get('/en')->assertOk()->assertDontSee('data-social="facebook"', false);
    }

    public function test_the_company_links_show_as_icons_in_the_ribbon_footer_and_mobile_menu(): void
    {
        $this->setLinks();
        $response = $this->get('/en')->assertOk();

        foreach ([
            'facebook' => 'https://www.facebook.com/serengetikingdomadventures',
            'instagram' => 'https://www.instagram.com/serengetikingdom',
            'linkedin' => 'https://www.linkedin.com/company/serengeti-kingdom-adventures',
            'tripadvisor' => 'https://www.tripadvisor.com/serengeti-kingdom-adventures',
            'google' => 'https://share.google/serengeti-kingdom',
        ] as $network => $url) {
            // Top ribbon, mobile menu and footer.
            $this->assertSame(3, substr_count($response->getContent(), 'href="'.$url.'"'), "{$network} link");
            $this->assertStringContainsString('data-social="'.$network.'"', $response->getContent());
        }

        $response->assertSee('aria-label="Serengeti Kingdom Adventures on LinkedIn"', false)
            ->assertSee('"sameAs":["https://www.facebook.com', false);

        $this->get('/fr')->assertSee('aria-label="Serengeti Kingdom Adventures sur Instagram"', false);
    }

    public function test_links_are_edited_in_the_settings_and_an_empty_one_is_hidden(): void
    {
        $this->setLinks();
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageSettings::class)
            ->assertSet('data.linkedin_url', 'https://www.linkedin.com/company/serengeti-kingdom-adventures')
            ->set('data.linkedin_url', '')
            ->set('data.google_url', 'https://g.page/r/serengeti-kingdom-adventures')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull(Setting::get('linkedin_url'));

        $this->get('/en')
            ->assertOk()
            ->assertDontSee('data-social="linkedin"', false)
            ->assertSee('href="https://g.page/r/serengeti-kingdom-adventures"', false);
    }
}

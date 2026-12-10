<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHomepage;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomepageSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_homepage_section_text_is_editable(): void
    {
        Setting::set('home_migration_heading', 'When to See the Herds');
        Setting::set('home_step_2_title', 'We Design It Together');
        Setting::set('home_blog_heading', 'Stories From the Bush');
        Setting::set('home_hero_button_primary', 'Start Planning Today');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('When to See the Herds')
            ->assertSee('We Design It Together')
            ->assertSee('Start Planning Today')
            ->assertDontSee('Great Migration Safari Calendar');
    }

    public function test_untouched_text_stays_translated(): void
    {
        $french = json_decode(file_get_contents(lang_path('fr.json')), true);

        // Saving the form stores the English defaults; they must still show translated.
        Setting::set('home_steps_heading', ManageHomepage::defaults()['home_steps_heading']);
        Setting::set('home_migration_1_period', 'Dec – Mar');

        $this->get(route('home', ['locale' => 'fr']))
            ->assertSee($french['How It Works'])
            ->assertSee(html_entity_decode($french['Dec &ndash; Mar']));
    }

    public function test_sections_can_be_hidden(): void
    {
        Setting::set('home_show_migration', '0');
        Setting::set('home_show_steps', '0');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Great Migration Safari Calendar')
            ->assertDontSee('How It Works')
            ->assertSee('Why Travel With Serengeti Kingdom?');
    }

    public function test_the_admin_form_saves_text_per_language_and_switches_for_all_languages(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageHomepage::class)
            ->fillForm(['home_blog_heading' => 'Safari Stories', 'home_show_team' => false])
            ->call('save')
            ->assertHasNoFormErrors()
            ->call('switchLocale', 'de')
            ->assertSet('data.home_show_team', false)
            ->fillForm(['home_blog_heading' => 'Safari-Geschichten'])
            ->call('save');

        $this->assertSame('Safari Stories', Setting::get('home_blog_heading'));
        $this->assertSame('Safari-Geschichten', Setting::get('home_blog_heading@de'));
        $this->assertSame('0', Setting::get('home_show_team'));
        $this->assertNull(Setting::get('home_show_team@de'));
    }

    public function test_the_migration_months_show_without_html_entities_in_the_form(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageHomepage::class)->assertSet('data.home_migration_1_period', 'Dec – Mar');
    }
}

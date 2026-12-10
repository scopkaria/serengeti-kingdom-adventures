<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\ContactNumbers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactNumbersTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_tanzania_number_is_the_main_number_and_whatsapp_by_default(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $response->assertSee('+255 762 298 391')
            ->assertSee('href="tel:+255762298391"', false)
            ->assertSee('href="https://wa.me/255762298391"', false)
            ->assertSee('aria-label="Tanzania"', false)
            ->assertDontSee('aria-label="United States"', false);
    }

    public function test_an_overseas_number_leads_and_takes_whatsapp_when_set(): void
    {
        Setting::set('us_phone', '+1 (212) 555-0100');
        Setting::set('us_contact_name', 'Jane Doe');
        Setting::set('us_contact_role', 'US Representative');

        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['+1 (212) 555-0100', '+255 762 298 391'])
            ->assertSee('Jane Doe')
            ->assertSee('href="https://wa.me/12125550100"', false)
            ->assertDontSee('wa.me/255', false);
    }

    public function test_team_popup_shows_the_us_number_for_the_named_us_contact(): void
    {
        Setting::set('us_phone', '+1 (212) 555-0100');
        Setting::set('us_contact_name', 'Jane Doe');
        TeamMember::create(['name' => 'Jane Doe', 'role' => 'US Representative', 'is_published' => true, 'sort_order' => 1]);
        TeamMember::create(['name' => 'John Guide', 'role' => 'Guide', 'is_published' => true, 'sort_order' => 2]);

        $member = fn (string $name) => collect(TeamMember::all())->firstWhere('name', $name);

        $jane = ContactNumbers::forTeamMember($member('Jane Doe'));
        $this->assertSame('+1 (212) 555-0100', $jane['number']);
        $this->assertSame('us', $jane['flag']);
        $this->assertStringStartsWith('https://wa.me/12125550100', $jane['whatsapp']);
        $this->assertNull(ContactNumbers::forTeamMember($member('John Guide')));
    }

    public function test_numbers_can_be_changed_in_settings(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageSettings::class)
            ->assertFormSet(['contact_phone' => '+255 762 298 391'])
            ->fillForm(['contact_phone' => '+255 700 000 000'])
            ->call('save');

        $this->assertSame('+255 700 000 000', Setting::get('contact_phone'));
        $this->get(route('home'))->assertSee('href="https://wa.me/255700000000"', false);
    }
}

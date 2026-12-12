<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\SuperAdminLogin;
use App\Filament\Pages\ManageSettings;
use App\Filament\Pages\SiteLockSettings;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteLock;
use Database\Seeders\AdminUserSeeder;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SiteLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_locked_site_shows_visitors_only_the_lock_message(): void
    {
        SiteLock::lock('Back online soon.');

        $this->get(route('home'))
            ->assertStatus(503)
            ->assertSee(SiteLock::HEADING)
            ->assertSee('Back online soon.')
            ->assertHeader('X-LiteSpeed-Cache-Control', 'no-cache');
    }

    public function test_an_unlocked_site_is_served_as_usual(): void
    {
        SiteLock::lock();
        SiteLock::unlock();

        $this->get(route('home'))->assertOk();
    }

    public function test_a_locked_site_locks_other_admins_out_of_the_admin_too(): void
    {
        SiteLock::lock();

        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertStatus(503)->assertSee(SiteLock::DEFAULT_MESSAGE);
        $this->get(route('home'))->assertStatus(503);
    }

    public function test_an_admin_who_already_has_the_admin_open_cannot_save_once_it_is_locked(): void
    {
        $this->actingAs(User::factory()->create());
        Setting::set('contact_phone', '+255 111');

        $html = $this->get(ManageSettings::getUrl())->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
        $snapshot = collect($matches[1])
            ->map(fn (string $snapshot) => html_entity_decode($snapshot))
            ->first(fn (string $snapshot) => (json_decode($snapshot, true)['memo']['name'] ?? null) === ManageSettings::class);

        SiteLock::lock();

        // A real Livewire request, so the panel's persistent middleware runs.
        $this->withHeaders(['X-Livewire' => '1'])
            ->postJson(route('default-livewire.update'), [
                '_token' => csrf_token(),
                'components' => [[
                    'snapshot' => $snapshot,
                    'updates' => ['data.contact_phone' => '+255 999'],
                    'calls' => [['method' => 'save', 'params' => [], 'metadata' => []]],
                ]],
            ])
            ->assertStatus(503);

        $this->assertSame('+255 111', Setting::get('contact_phone'));
    }

    public function test_super_admins_keep_full_access_and_can_still_sign_in(): void
    {
        SiteLock::lock();

        $this->get('/scopz-login')->assertOk();
        $this->get('/login')->assertStatus(503);

        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/admin')->assertOk();
        $this->get(route('home'))->assertOk()->assertHeader('X-LiteSpeed-Cache-Control', 'no-cache');
    }

    public function test_only_super_admins_can_open_the_site_lock_page(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(SiteLockSettings::getUrl())->assertForbidden();

        $this->actingAs(User::factory()->superAdmin()->create());
        $this->get(SiteLockSettings::getUrl())->assertOk();
    }

    public function test_a_super_admin_can_lock_and_unlock_the_site(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(SiteLockSettings::class)
            ->fillForm(['locked' => true, 'message' => 'Awaiting payment.'])
            ->call('save');

        $this->assertTrue(SiteLock::isLocked());
        $this->assertSame('Awaiting payment.', SiteLock::message());

        Livewire::test(SiteLockSettings::class)
            ->fillForm(['locked' => false])
            ->call('save');

        $this->assertFalse(SiteLock::isLocked());
    }

    public function test_other_admins_cannot_see_or_edit_super_admin_accounts(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $colleague = User::factory()->create();
        $this->actingAs(User::factory()->create());

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$colleague])
            ->assertCanNotSeeTableRecords([$superAdmin]);

        $this->get(EditUser::getUrl(['record' => $superAdmin]))->assertNotFound();
    }

    public function test_the_deploy_seeder_makes_the_configured_account_a_super_admin(): void
    {
        $existing = User::factory()->create(['email' => 'dev@example.com', 'is_active' => false]);

        putenv('SUPER_ADMIN_EMAIL=dev@example.com');
        putenv('SUPER_ADMIN_PASSWORD=secret-password');

        try {
            $this->seed(AdminUserSeeder::class);
        } finally {
            putenv('SUPER_ADMIN_EMAIL');
            putenv('SUPER_ADMIN_PASSWORD');
        }

        $existing->refresh();
        $this->assertTrue($existing->is_super_admin);
        $this->assertTrue($existing->is_active);
    }

    public function test_admins_sign_in_at_login_and_guests_are_sent_there(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->get('/admin/login')->assertNotFound();

        $admin = User::factory()->create(['password' => 'secret-password']);

        Livewire::test(Login::class)
            ->fillForm(['email' => $admin->email, 'password' => 'secret-password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($admin);
    }

    public function test_only_super_admins_can_sign_in_at_the_super_admin_login(): void
    {
        $admin = User::factory()->create(['password' => 'secret-password']);

        Livewire::test(SuperAdminLogin::class)
            ->fillForm(['email' => $admin->email, 'password' => 'secret-password'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();

        $superAdmin = User::factory()->superAdmin()->create(['password' => 'secret-password']);

        Livewire::test(SuperAdminLogin::class)
            ->fillForm(['email' => $superAdmin->email, 'password' => 'secret-password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($superAdmin);
    }
}

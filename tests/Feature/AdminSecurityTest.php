<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Livewire\MediaField;
use App\Models\Tour;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_switched_off_accounts_cannot_open_the_admin(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => false]));

        $this->get('/admin')->assertForbidden();
    }

    public function test_active_accounts_can(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk();
    }

    public function test_responses_carry_security_headers_and_the_admin_is_not_indexed(): void
    {
        $this->get(route('home'))
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Robots-Tag');

        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_media_components_refuse_anyone_who_is_not_a_signed_in_admin(): void
    {
        $tour = Tour::factory()->create();

        Livewire::test(MediaField::class, ['targetType' => Tour::class, 'targetId' => $tour->id, 'collection' => 'gallery'])
            ->assertForbidden();
    }

    public function test_admins_cannot_delete_or_lock_out_their_own_account(): void
    {
        $me = User::factory()->create();
        $colleague = User::factory()->create();
        $this->actingAs($me);

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($me))
            ->assertActionVisible(TestAction::make(DeleteAction::class)->table($colleague));

        Livewire::test(EditUser::class, ['record' => $me->getRouteKey()])
            ->assertActionHidden(DeleteAction::class)
            ->assertFormFieldDisabled('is_active');
    }

    public function test_new_admins_need_a_strong_password(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'short', 'is_active' => true])
            ->call('create')
            ->assertHasFormErrors(['password']);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'Serengeti2026Safari', 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(User::query()->where('email', 'asha@example.com')->firstOrFail()->is_active);
    }

    public function test_two_factor_secrets_are_encrypted_and_signing_in_is_recorded(): void
    {
        $user = User::factory()->create(['password' => 'Serengeti2026Safari']);
        $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        $this->assertNotSame('JBSWY3DPEHPK3PXP', \DB::table('users')->where('id', $user->id)->value('app_authentication_secret'));
        $this->assertTrue($user->fresh()->hasTwoFactorAuthentication());

        auth('web')->login($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_the_profile_page_offers_two_factor_sign_in(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/profile')->assertOk()->assertSee('Authenticator app');
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the first admin login from ADMIN_EMAIL / ADMIN_PASSWORD in .env, since
 * production (cPanel, no terminal) can't run the interactive
 * `php artisan make:filament-user` command. Safe to run on every deploy: it only
 * ever creates the user once (firstOrCreate, keyed by email) and never touches an
 * existing user's password, so changing your password later in the admin panel
 * sticks even though this seeder keeps running. SUPER_ADMIN_EMAIL / SUPER_ADMIN_PASSWORD
 * do the same for the super admin account.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->createAdmin(env('ADMIN_EMAIL'), env('ADMIN_PASSWORD'), 'Admin');
        $this->createSuperAdmin(env('SUPER_ADMIN_EMAIL'), env('SUPER_ADMIN_PASSWORD'));
    }

    protected function createAdmin(?string $email, ?string $password, string $name): ?User
    {
        if (! $email || ! $password) {
            return null;
        }

        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make($password)]
        );
    }

    /**
     * The super admin (SUPER_ADMIN_EMAIL) can lock the whole site and is hidden from
     * other admins. The flag can only be given here, never from the admin panel.
     */
    protected function createSuperAdmin(?string $email, ?string $password): void
    {
        $user = $this->createAdmin($email, $password, 'Super Admin')
            ?? ($email ? User::where('email', $email)->first() : null);

        if ($user && ! $user->is_super_admin) {
            $user->forceFill(['is_super_admin' => true, 'is_active' => true])->save();
        }
    }
}

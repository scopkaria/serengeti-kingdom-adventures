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
 * sticks even though this seeder keeps running.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            return;
        }

        User::firstOrCreate(
            ['email' => $email],
            ['name' => 'Admin', 'password' => Hash::make($password)]
        );
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database: the first admin login (from ADMIN_EMAIL and
     * ADMIN_PASSWORD in .env) and the starting Serengeti Kingdom Adventures content.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            SerengetiKingdomSeeder::class,
        ]);
    }
}

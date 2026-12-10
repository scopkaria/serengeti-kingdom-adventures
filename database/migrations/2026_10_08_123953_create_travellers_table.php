<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Website visitors who keep a wishlist. There is no password: they sign in with a
     * single-use link sent to their email address.
     */
    public function up(): void
    {
        Schema::create('travellers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('locale', 5)->default('en');
            $table->boolean('wants_updates')->default(false);
            $table->timestamp('wants_updates_at')->nullable();
            $table->string('share_token', 64)->nullable()->unique();
            $table->rememberToken();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travellers');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Single-use sign-in links. Only a SHA-256 hash of each token is stored, so a copy of
     * the database cannot be used to sign in. The traveller account itself is created only
     * when a link is confirmed, so every account has a verified email address.
     */
    public function up(): void
    {
        Schema::create('traveller_login_tokens', function (Blueprint $table) {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->string('email')->index();
            $table->string('name');
            $table->string('locale', 5)->default('en');
            $table->boolean('wants_updates')->default(false);
            $table->foreignId('pending_tour_id')->nullable()->constrained('tours')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traveller_login_tokens');
    }
};

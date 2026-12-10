<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accommodations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('destination_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('star_rating')->nullable();
            $table->longText('description')->nullable();
            $table->json('amenities')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedBigInteger('legacy_wp_id')->nullable()->unique();
            $table->seoFields();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accommodations');
    }
};

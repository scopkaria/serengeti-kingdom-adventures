<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A climbing route on a mountain (e.g. Kilimanjaro's Machame Route): its facts, the
     * camps along the way (waypoints, for the map and altitude profile), the trail line
     * (track) and, optionally, the tour package that climbs it.
     */
    public function up(): void
    {
        Schema::create('mountain_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mountain_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tour_id')->nullable()->constrained()->nullOnDelete();
            $table->json('name');
            $table->string('slug');
            $table->json('nickname')->nullable();
            $table->json('tagline')->nullable();
            $table->json('summary')->nullable();
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('min_days')->nullable();
            $table->unsignedSmallInteger('max_days')->nullable();
            $table->unsignedSmallInteger('distance_km')->nullable();
            $table->unsignedInteger('summit_m')->nullable();
            $table->string('difficulty', 20)->nullable();
            $table->string('traffic', 20)->nullable();
            $table->string('accommodation', 20)->nullable();
            $table->json('start_point')->nullable();
            $table->json('end_point')->nullable();
            $table->json('best_for')->nullable();
            $table->json('highlights')->nullable();
            $table->json('considerations')->nullable();
            $table->json('waypoints')->nullable();
            $table->json('track')->nullable();
            $table->json('itinerary')->nullable();
            $table->json('faqs')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->string('og_image')->nullable();
            $table->string('canonical_url')->nullable();
            $table->boolean('noindex')->default(false);
            $table->timestamps();

            $table->unique(['mountain_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mountain_routes');
    }
};

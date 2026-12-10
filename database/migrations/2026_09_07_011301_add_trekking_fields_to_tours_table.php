<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->unsignedInteger('max_altitude')->nullable()->after('duration_days');
            $table->json('fitness_requirements')->nullable()->after('exclusions');
            $table->json('what_to_bring')->nullable()->after('fitness_requirements');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['max_altitude', 'fitness_requirements', 'what_to_bring']);
        });
    }
};

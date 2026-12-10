<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The cycling route of a bike tour: distance, riding time, difficulty and climbing,
     * with the numbered stops and the line of the route for its map.
     */
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->json('ride')->nullable()->after('video_url');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn('ride');
        });
    }
};

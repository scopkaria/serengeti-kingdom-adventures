<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A "New" badge for recently launched tours, and a link to a video of the tour
     * (an Instagram reel or YouTube video) shown on its page.
     */
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->boolean('is_new')->default(false)->after('is_featured');
            $table->string('video_url')->nullable()->after('what_to_bring');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['is_new', 'video_url']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When subscribers were emailed about a post. Posts already published are marked as
     * done, so only posts published from now on are sent.
     */
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->timestamp('subscribers_notified_at')->nullable()->after('published_at');
        });

        DB::table('blog_posts')->where('is_published', true)->update(['subscribers_notified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropColumn('subscribers_notified_at');
        });
    }
};

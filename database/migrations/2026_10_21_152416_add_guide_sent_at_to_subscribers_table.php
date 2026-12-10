<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the Mountain Packing Guide was emailed to a subscriber, so asking again gives the
     * download straight away instead of a second email. Those who asked before this column
     * existed are marked from their sign-up.
     */
    public function up(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->timestamp('guide_sent_at')->nullable()->after('brevo_synced_at');
        });

        DB::table('subscribers')->where('source', 'packing_list')->update(['guide_sent_at' => DB::raw('subscribed_at')]);
    }

    public function down(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn('guide_sent_at');
        });
    }
};

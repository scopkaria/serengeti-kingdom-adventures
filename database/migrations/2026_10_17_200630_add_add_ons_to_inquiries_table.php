<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The add-ons chosen on a trip request (balloon safari, town tour…), as they were
     * priced when the request was sent: [{id, name, price_from, price_to}].
     */
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->json('add_ons')->nullable()->after('bike_ride_id');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropColumn('add_ons');
        });
    }
};

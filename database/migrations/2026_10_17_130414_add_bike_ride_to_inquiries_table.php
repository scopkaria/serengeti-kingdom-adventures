<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The bike ride add-on on a trip request, and the estimate shown to the visitor
     * (package price and bike rides, times the number of travellers).
     */
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->boolean('wants_bike_ride')->default(false)->after('tour_id');
            $table->foreignId('bike_ride_id')->nullable()->after('wants_bike_ride')->constrained('tours')->nullOnDelete();
            $table->decimal('estimated_total', 10, 2)->nullable()->after('bike_ride_id');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bike_ride_id');
            $table->dropColumn(['wants_bike_ride', 'estimated_total']);
        });
    }
};

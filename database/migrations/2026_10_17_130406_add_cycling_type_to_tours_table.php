<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bike rides (App\Models\BikeRide) live in the tours table as type "cycling": add-ons to
     * any package, not packages themselves.
     */
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->enum('type', ['safari', 'trekking', 'zanzibar', 'combo', 'cycling'])->default('safari')->change();
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->enum('type', ['safari', 'trekking', 'zanzibar', 'combo'])->default('safari')->change();
        });
    }
};

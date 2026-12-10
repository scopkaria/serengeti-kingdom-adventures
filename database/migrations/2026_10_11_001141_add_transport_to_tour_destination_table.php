<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How travellers arrive at each stop of a tour ("drive" or "flight"), so the route map
     * can draw flight legs differently from road legs. The flights below are the
     * in-country flights listed in the client's tour summary.
     */
    public function up(): void
    {
        Schema::table('tour_destination', function (Blueprint $table) {
            $table->string('transport', 10)->default('drive');
        });

        $flights = [
            'southern-serengeti-ngorongoro-lake-manyara-safari-8-days' => ['southern-serengeti', 'ngorongoro-crater'],
            'southern-serengeti-ngorongoro-manyara-tarangire-safari-10-days' => ['southern-serengeti', 'ngorongoro-crater'],
            'northern-serengeti-ngorongoro-tarangire-safari-9-days' => ['northern-serengeti', 'ngorongoro-crater'],
            'northern-central-serengeti-ngorongoro-safari-9-days' => ['northern-serengeti', 'central-serengeti', 'ngorongoro-crater'],
            'northern-central-serengeti-ngorongoro-tarangire-safari-11-days' => ['northern-serengeti', 'central-serengeti', 'ngorongoro-crater'],
            'zanzibar-archipelago-of-islands' => ['zanzibar'],
        ];

        foreach ($flights as $tourSlug => $destinationSlugs) {
            $tourId = DB::table('tours')->where('slug', $tourSlug)->value('id');

            if ($tourId === null) {
                continue;
            }

            DB::table('tour_destination')
                ->where('tour_id', $tourId)
                ->whereIn('destination_id', DB::table('destinations')->whereIn('slug', $destinationSlugs)->pluck('id'))
                ->update(['transport' => 'flight']);
        }
    }

    public function down(): void
    {
        Schema::table('tour_destination', function (Blueprint $table) {
            $table->dropColumn('transport');
        });
    }
};

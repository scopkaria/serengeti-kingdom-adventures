<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Map coordinates for destinations, and the order a tour visits its destinations (its
 * route on the tour map). Known destinations and tours are filled in so the maps work
 * straight away; both can be changed in the admin.
 */
return new class extends Migration
{
    /**
     * @var array<string, array{0: float, 1: float}>
     */
    protected array $coordinates = [
        'arusha' => [-3.3869, 36.6830],
        'mountain-kilimanjaro' => [-3.0674, 37.3556],
        'west-kilimanjaro' => [-2.8833, 37.0500],
        'tarangire-national-park' => [-3.8333, 36.0000],
        'lake-manyara-national-park' => [-3.5300, 35.8200],
        'ngorongoro-crater' => [-3.1750, 35.5875],
        'serengeti-national-park' => [-2.3333, 34.8333],
        'central-serengeti' => [-2.4333, 34.8167],
        'northern-serengeti' => [-1.5700, 34.8900],
        'southern-serengeti' => [-3.0000, 34.9800],
        'lake-eyasi' => [-3.6000, 35.0500],
        'lake-natron' => [-2.4167, 36.0500],
        'zanzibar' => [-6.1659, 39.2026],
        'mkomazi-national-park' => [-4.0000, 38.1000],
    ];

    /**
     * The order each tour visits its destinations.
     *
     * @var array<string, array<int, string>>
     */
    protected array $routes = [
        'kilimanjaro-mountain-tour' => ['arusha', 'mountain-kilimanjaro'],
        'ngorongoro-crater-tarangire-safari-7-days' => ['tarangire-national-park', 'ngorongoro-crater'],
        'ngorongoro-crater-lake-manyara-tarangire-safari-8-days' => ['tarangire-national-park', 'lake-manyara-national-park', 'ngorongoro-crater'],
        'southern-serengeti-ngorongoro-lake-manyara-safari-8-days' => ['southern-serengeti', 'ngorongoro-crater', 'lake-manyara-national-park'],
        'southern-serengeti-ngorongoro-manyara-tarangire-safari-10-days' => ['southern-serengeti', 'ngorongoro-crater', 'lake-manyara-national-park', 'tarangire-national-park'],
        'northern-serengeti-ngorongoro-tarangire-safari-9-days' => ['northern-serengeti', 'ngorongoro-crater', 'tarangire-national-park'],
        'northern-central-serengeti-ngorongoro-safari-9-days' => ['northern-serengeti', 'central-serengeti', 'ngorongoro-crater'],
        'northern-central-serengeti-ngorongoro-tarangire-safari-11-days' => ['northern-serengeti', 'central-serengeti', 'ngorongoro-crater', 'tarangire-national-park'],
    ];

    public function up(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->decimal('latitude', 9, 6)->nullable()->after('country');
            $table->decimal('longitude', 9, 6)->nullable()->after('latitude');
        });

        Schema::table('tour_destination', function (Blueprint $table) {
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        foreach ($this->coordinates as $slug => [$latitude, $longitude]) {
            DB::table('destinations')->where('slug', $slug)->update(['latitude' => $latitude, 'longitude' => $longitude]);
        }

        foreach ($this->routes as $tourSlug => $destinationSlugs) {
            $tourId = DB::table('tours')->where('slug', $tourSlug)->value('id');

            foreach ($destinationSlugs as $position => $destinationSlug) {
                DB::table('tour_destination')
                    ->where('tour_id', $tourId)
                    ->where('destination_id', DB::table('destinations')->where('slug', $destinationSlug)->value('id'))
                    ->update(['sort_order' => $position]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('tour_destination', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });

        Schema::table('destinations', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};

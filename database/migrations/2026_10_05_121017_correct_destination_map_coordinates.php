<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Moves the destination map points onto the parks and lakes themselves, using the
 * positions OpenStreetMap (the map's own data) gives for each protected area or lake.
 * The first set placed Tarangire at Lake Burunge, outside the park. Only points still at
 * their original value are changed, so coordinates edited in the admin are kept.
 */
return new class extends Migration
{
    /**
     * slug => [[old latitude, old longitude], [new latitude, new longitude]]
     *
     * @var array<string, array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}}>
     */
    protected array $corrections = [
        'arusha' => [[-3.3869, 36.6830], [-3.3697, 36.6881]],
        'mountain-kilimanjaro' => [[-3.0674, 37.3556], [-3.0646, 37.3586]],
        'west-kilimanjaro' => [[-2.8833, 37.0500], [-2.8591, 36.9805]],
        'tarangire-national-park' => [[-3.8333, 36.0000], [-4.1248, 36.0857]],
        'lake-manyara-national-park' => [[-3.5300, 35.8200], [-3.5830, 35.7812]],
        'ngorongoro-crater' => [[-3.1750, 35.5875], [-3.1766, 35.5788]],
        'serengeti-national-park' => [[-2.3333, 34.8333], [-2.3713, 34.6984]],
        'central-serengeti' => [[-2.4333, 34.8167], [-2.4467, 34.8191]],
        'northern-serengeti' => [[-1.5700, 34.8900], [-1.5644, 34.8860]],
        'southern-serengeti' => [[-3.0000, 34.9800], [-3.0033, 34.9970]],
        'lake-eyasi' => [[-3.6000, 35.0500], [-3.5924, 35.1280]],
        'lake-natron' => [[-2.4167, 36.0500], [-2.3480, 36.0261]],
        'zanzibar' => [[-6.1659, 39.2026], [-6.1627, 39.1897]],
        'mkomazi-national-park' => [[-4.0000, 38.1000], [-4.1677, 38.2526]],
    ];

    public function up(): void
    {
        $this->apply(0, 1);
    }

    public function down(): void
    {
        $this->apply(1, 0);
    }

    protected function apply(int $from, int $to): void
    {
        foreach ($this->corrections as $slug => $points) {
            [$latitude, $longitude] = $points[$from];

            DB::table('destinations')
                ->where('slug', $slug)
                ->where(fn ($query) => $query
                    ->whereNull('latitude')
                    ->orWhere(fn ($query) => $query
                        ->whereBetween('latitude', [$latitude - 0.00001, $latitude + 0.00001])
                        ->whereBetween('longitude', [$longitude - 0.00001, $longitude + 0.00001])))
                ->update(['latitude' => $points[$to][0], 'longitude' => $points[$to][1]]);
        }
    }
};

<?php

namespace App\Models;

use Database\Factories\BikeRideFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * A guided bike ride: an add-on to any package (safari, climb or beach holiday) at a set
 * price per person (Setting "bike_addon_price"), not a package of its own. Rides are rows
 * of the tours table with type "cycling", so they share the tour fields, translations,
 * media and SEO; App\Models\Tour leaves them out of every package list.
 */
#[UseFactory(BikeRideFactory::class)]
class BikeRide extends Tour
{
    public const TYPE = 'cycling';

    public const DEFAULT_PRICE = 200;

    /**
     * What a ride can include, ticked per ride in the admin (key => English label,
     * translated when shown). Anything else goes in the ride's own "inclusions" list.
     *
     * @var array<string, string>
     */
    public const INCLUDED_OPTIONS = [
        'guide' => 'Professional cycling guide',
        'bike' => 'Mountain bike, set up for your height',
        'helmet' => 'Helmet',
        'gloves' => 'Cycling gloves',
        'water' => 'Bottled drinking water',
        'drinks' => 'Soft drinks and juices',
        'coffee' => 'Coffee or tea break',
        'snacks' => 'Snacks and fresh fruit',
        'lunch' => 'Packed lunch',
        'support_vehicle' => 'Support vehicle carrying the bikes, water and spares',
        'transfer' => 'Transfer to the start and back',
        'repair_kit' => 'Repair kit, pump and spare tubes',
        'first_aid' => 'First-aid kit',
        'park_fees' => 'Park entry and cycling fees',
        'community_fees' => 'Village and community fees',
        'photos' => 'Photos of your ride',
    ];

    /**
     * Ticked for a new ride until the admin changes them.
     *
     * @var array<int, string>
     */
    public const DEFAULT_INCLUDED = ['guide', 'bike', 'helmet', 'water', 'drinks', 'coffee', 'snacks', 'support_vehicle', 'repair_kit', 'first_aid'];

    /**
     * Everything the ride includes, in the visitor's language: the ticked items in list
     * order, then the ride's own extra items.
     *
     * @return array<int, string>
     */
    public function includedItems(): array
    {
        $ticked = array_values(array_intersect(array_keys(self::INCLUDED_OPTIONS), (array) ($this->ride['included'] ?? [])));

        return [
            ...array_map(fn (string $key) => __(self::INCLUDED_OPTIONS[$key]), $ticked),
            ...array_values(array_filter((array) $this->inclusions)),
        ];
    }

    protected $table = 'tours';

    protected $attributes = [
        'type' => self::TYPE,
        'currency' => 'USD',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('rides', fn (Builder $query) => $query->where($query->qualifyColumn('type'), self::TYPE));
        static::saving(fn (BikeRide $ride) => $ride->type = self::TYPE);
    }

    /**
     * Pivot tables and related rows refer to the tours table as "tour_id".
     */
    public function getForeignKey(): string
    {
        return 'tour_id';
    }

    /**
     * The add-on price per person, in US dollars.
     */
    public static function addOnPrice(): int
    {
        return max(0, (int) Setting::get('bike_addon_price', self::DEFAULT_PRICE));
    }

    /**
     * The published rides in menu order (the ride marked "Show first", then in the order they were added).
     *
     * @return Collection<int, BikeRide>
     */
    public static function published(): Collection
    {
        return static::query()
            ->where('is_published', true)
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->get();
    }
}

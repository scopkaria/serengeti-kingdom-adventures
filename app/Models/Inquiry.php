<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inquiry extends Model
{
    protected $fillable = [
        'full_name', 'email', 'phone', 'preferred_travel_dates', 'traveler_count',
        'countries_of_interest', 'safari_type', 'message', 'tour_id', 'status',
        'wants_bike_ride', 'bike_ride_id', 'add_ons', 'estimated_total', 'wants_newsletter',
    ];

    protected $casts = [
        'wants_bike_ride' => 'boolean',
        'wants_newsletter' => 'boolean',
        'add_ons' => 'array',
        'estimated_total' => 'decimal:2',
    ];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function bikeRide(): BelongsTo
    {
        return $this->belongsTo(BikeRide::class);
    }
}

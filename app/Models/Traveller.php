<?php

namespace App\Models;

use Database\Factories\TravellerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/**
 * A website visitor with a wishlist. Signs in through the "traveller" guard with a
 * single-use emailed link (see TravellerLoginToken); there is no password.
 */
class Traveller extends Authenticatable
{
    /** @use HasFactory<TravellerFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email', 'locale', 'wants_updates', 'wants_updates_at', 'email_verified_at', 'last_login_at'];

    protected $hidden = ['remember_token', 'share_token'];

    protected function casts(): array
    {
        return [
            'wants_updates' => 'boolean',
            'wants_updates_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Deleting a traveller also removes any sign-in links issued to their address, so
     * nothing personal is left behind (wishlist rows are removed by the database).
     */
    protected static function booted(): void
    {
        static::deleting(fn (Traveller $traveller) => TravellerLoginToken::query()->where('email', $traveller->email)->delete());
    }

    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Tour::class, 'wishlist_items')->withTimestamps();
    }

    /**
     * Turn sharing on with a fresh, unguessable link. Any earlier link stops working.
     */
    public function startSharing(): string
    {
        $this->forceFill(['share_token' => Str::random(48)])->save();

        return $this->share_token;
    }

    public function stopSharing(): void
    {
        $this->forceFill(['share_token' => null])->save();
    }

    public function setWantsUpdates(bool $wantsUpdates): void
    {
        $this->forceFill([
            'wants_updates' => $wantsUpdates,
            'wants_updates_at' => $wantsUpdates ? now() : null,
        ])->save();
    }

    public function firstName(): string
    {
        return Str::before(trim($this->name), ' ') ?: $this->name;
    }
}

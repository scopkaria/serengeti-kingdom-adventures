<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A single-use, short-lived link that signs a traveller in to their wishlist. Only a
 * SHA-256 hash of the token is stored; the plain token exists only in the email.
 */
class TravellerLoginToken extends Model
{
    public const LIFETIME_MINUTES = 30;

    protected $fillable = ['token_hash', 'email', 'name', 'locale', 'wants_updates', 'pending_tour_id', 'expires_at', 'used_at'];

    protected function casts(): array
    {
        return [
            'wants_updates' => 'boolean',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function pendingTour(): BelongsTo
    {
        return $this->belongsTo(Tour::class, 'pending_tour_id');
    }

    /**
     * Create a sign-in link for this email address and return the plain token.
     */
    public static function issue(string $email, string $name, string $locale, bool $wantsUpdates, ?int $pendingTourId): string
    {
        $token = Str::random(64);

        static::create([
            'token_hash' => static::hash($token),
            'email' => Str::lower(trim($email)),
            'name' => trim($name),
            'locale' => $locale,
            'wants_updates' => $wantsUpdates,
            'pending_tour_id' => $pendingTourId,
            'expires_at' => now()->addMinutes(static::LIFETIME_MINUTES),
        ]);

        return $token;
    }

    public static function findValid(string $token): ?self
    {
        return static::query()->usable()->where('token_hash', static::hash($token))->first();
    }

    /**
     * Use the link: create or update the traveller, add the trip they were saving, and
     * make sure this (and every other open link for the address) can never be used again.
     * Returns null when the link was already used, expired, or is used by two requests at
     * once (the row is locked, so only one can win).
     */
    public static function consume(string $token): ?Traveller
    {
        return DB::transaction(function () use ($token): ?Traveller {
            $login = static::query()->usable()->where('token_hash', static::hash($token))->lockForUpdate()->first();

            if ($login === null) {
                return null;
            }

            static::query()->where('email', $login->email)->whereNull('used_at')->update(['used_at' => now()]);

            $traveller = Traveller::firstOrNew(['email' => $login->email]);
            $traveller->fill([
                'name' => $traveller->exists ? $traveller->name : $login->name,
                'locale' => $login->locale,
                'email_verified_at' => $traveller->email_verified_at ?? now(),
                'last_login_at' => now(),
            ])->save();

            if ($login->wants_updates && ! $traveller->wants_updates) {
                $traveller->setWantsUpdates(true);
            }

            if ($login->pending_tour_id && Tour::query()->whereKey($login->pending_tour_id)->where('is_published', true)->exists()) {
                $traveller->wishlist()->syncWithoutDetaching([$login->pending_tour_id]);
            }

            return $traveller;
        });
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public function scopeUsable(Builder $query): void
    {
        $query->whereNull('used_at')->where('expires_at', '>', now());
    }
}

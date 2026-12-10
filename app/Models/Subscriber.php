<?php

namespace App\Models;

use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/**
 * A newsletter subscriber: news, offers and new blog posts by email, in their language.
 */
class Subscriber extends Model
{
    use HasFactory;

    public const SOURCES = [
        'popup' => 'Newsletter popup',
        'footer' => 'Footer form',
        'trip_request' => 'Trip request form',
        'admin' => 'Added in the admin',
        'packing_list' => 'Packing guide download',
        'resources' => 'Resources page download',
        'import' => 'Imported',
    ];

    protected $fillable = ['email', 'name', 'locale', 'source', 'subscribed_at', 'unsubscribed_at', 'brevo_synced_at', 'guide_sent_at', 'ip_address'];

    protected function casts(): array
    {
        return [
            'subscribed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'brevo_synced_at' => 'datetime',
            'guide_sent_at' => 'datetime',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)));
    }

    /**
     * @param  Builder<Subscriber>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('unsubscribed_at');
    }

    public function isActive(): bool
    {
        return $this->unsubscribed_at === null;
    }

    /**
     * Subscribes (or subscribes again) an email address, keeping the name it already has.
     *
     * @param  array{name?: ?string, locale?: ?string, source?: ?string, ip_address?: ?string}  $details
     */
    public static function subscribe(string $email, array $details = []): self
    {
        $subscriber = static::query()->firstOrNew(['email' => mb_strtolower(trim($email))]);

        $subscriber->fill(array_filter([
            'name' => $details['name'] ?? null ?: $subscriber->name,
            'locale' => $details['locale'] ?? null ?: ($subscriber->locale ?? app()->getLocale()),
            'source' => $subscriber->exists ? $subscriber->source : ($details['source'] ?? 'popup'),
            'ip_address' => $details['ip_address'] ?? null,
        ], fn ($value) => $value !== null));

        if (! $subscriber->exists || $subscriber->unsubscribed_at !== null) {
            $subscriber->subscribed_at = now();
            $subscriber->unsubscribed_at = null;
        }

        $subscriber->save();

        return $subscriber;
    }

    public function unsubscribe(): void
    {
        if ($this->unsubscribed_at === null) {
            $this->update(['unsubscribed_at' => now()]);
        }
    }

    /**
     * The one-click unsubscribe address in every email (a signed link that never expires).
     */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['locale' => $this->locale ?: Locales::default(), 'subscriber' => $this->id]);
    }

    public function firstName(): ?string
    {
        return $this->name ? strtok($this->name, ' ') : null;
    }
}

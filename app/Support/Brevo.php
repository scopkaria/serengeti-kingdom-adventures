<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Subscriber;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Brevo (formerly Sendinblue), through its v3 API: keeps the subscriber list in a Brevo
 * contact list, and can send an email campaign to that list. Set up in Marketing → Email
 * Marketing (API key, list and sender).
 */
class Brevo
{
    public const BASE_URL = 'https://api.brevo.com/v3';

    public static function apiKey(): ?string
    {
        $stored = Setting::get('brevo_api_key');

        return filled($stored) ? rescue(fn () => Crypt::decryptString($stored), null, false) : null;
    }

    public static function listId(): ?int
    {
        $listId = (int) Setting::get('brevo_list_id');

        return $listId > 0 ? $listId : null;
    }

    public static function isConfigured(): bool
    {
        return filled(static::apiKey()) && static::listId() !== null;
    }

    /**
     * The sender of campaigns: the name and address chosen in the settings (the address must
     * be a verified sender in Brevo), otherwise the site's mail sender.
     *
     * @return array{name: string, email: string}
     */
    public static function sender(): array
    {
        return [
            'name' => Setting::get('newsletter_sender_name') ?: config('mail.from.name'),
            'email' => Setting::get('newsletter_sender_email') ?: config('mail.from.address'),
        ];
    }

    protected function client(): PendingRequest
    {
        return Http::baseUrl(self::BASE_URL)
            ->withHeaders(['api-key' => (string) static::apiKey()])
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    /**
     * The Brevo account the key belongs to (used to test the connection).
     *
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function account(): array
    {
        return $this->client()->get('/account')->throw()->json();
    }

    /**
     * Adds the subscriber to the Brevo list, or updates their name if they are already there.
     *
     * @throws RequestException
     */
    public function syncContact(Subscriber $subscriber): void
    {
        $name = trim((string) $subscriber->name);

        $this->client()->post('/contacts', [
            'email' => $subscriber->email,
            'attributes' => array_filter([
                'FIRSTNAME' => $name !== '' ? strtok($name, ' ') : null,
                'LASTNAME' => str_contains($name, ' ') ? trim(substr($name, strpos($name, ' ') + 1)) : null,
            ]),
            'listIds' => [static::listId()],
            'updateEnabled' => true,
        ])->throw();

        $subscriber->forceFill(['brevo_synced_at' => now()])->saveQuietly();
    }

    /**
     * Takes an unsubscribed address off the Brevo list (a 400 means it was not on it).
     *
     * @throws RequestException
     */
    public function removeContact(Subscriber $subscriber): void
    {
        $response = $this->client()->post('/contacts/lists/'.static::listId().'/contacts/remove', [
            'emails' => [$subscriber->email],
        ]);

        if ($response->status() !== 400) {
            $response->throw();
        }
    }

    /**
     * Creates an email campaign to the Brevo list and sends it straight away.
     *
     * @return int The Brevo campaign id.
     *
     * @throws RequestException
     */
    public function sendCampaign(string $name, string $subject, string $html, ?string $previewText = null): int
    {
        $campaignId = (int) $this->client()->post('/emailCampaigns', array_filter([
            'name' => $name,
            'subject' => $subject,
            'previewText' => $previewText,
            'sender' => static::sender(),
            'htmlContent' => $html,
            'recipients' => ['listIds' => [static::listId()]],
        ]))->throw()->json('id');

        $this->client()->post("/emailCampaigns/{$campaignId}/sendNow")->throw();

        return $campaignId;
    }
}

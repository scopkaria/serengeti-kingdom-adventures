<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * The company's social media and review pages (editable afterwards in Settings →
     * General Settings → Social media).
     */
    public function up(): void
    {
        $links = [
            // Serengeti Kingdom Adventures' social pages: fill in via Settings → General Settings → Social media.
            'facebook_url' => null,
            'instagram_url' => null,
            'linkedin_url' => null,
            'tripadvisor_url' => null,
            'google_url' => null,
        ];

        foreach ($links as $key => $url) {
            Setting::set($key, $url);
        }
    }

    public function down(): void
    {
        foreach (['linkedin_url', 'google_url'] as $key) {
            Setting::set($key, null);
        }
    }
};

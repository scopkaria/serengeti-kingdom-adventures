<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The company's social media and review pages, edited in Settings → General Settings
 * (Social media). Shown in the top ribbon, the footer, the mobile menu and every email.
 */
class SocialLinks
{
    /**
     * In display order: setting key, name and icon (24×24 SVG path).
     *
     * @var array<string, array{setting: string, label: string, icon: string}>
     */
    public const NETWORKS = [
        'facebook' => [
            'setting' => 'facebook_url',
            'label' => 'Facebook',
            'icon' => 'M22 12a10 10 0 10-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0022 12z',
        ],
        'instagram' => [
            'setting' => 'instagram_url',
            'label' => 'Instagram',
            'icon' => 'M12 2.16c3.2 0 3.58.01 4.85.07 3.25.15 4.77 1.69 4.92 4.92.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.15 3.23-1.66 4.77-4.92 4.92-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-3.26-.15-4.77-1.7-4.92-4.92C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85C2.38 3.92 3.9 2.38 7.15 2.23 8.42 2.17 8.8 2.16 12 2.16zM12 0C8.74 0 8.33.01 7.05.07 2.7.27.27 2.69.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.2 4.36 2.62 6.78 6.98 6.98C8.33 23.99 8.74 24 12 24s3.67-.01 4.95-.07c4.35-.2 6.78-2.62 6.98-6.98.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.2-4.35-2.62-6.78-6.98-6.98C15.67.01 15.26 0 12 0zm0 5.84a6.16 6.16 0 100 12.32 6.16 6.16 0 000-12.32zM12 16a4 4 0 110-8 4 4 0 010 8zm6.4-11.85a1.44 1.44 0 100 2.88 1.44 1.44 0 000-2.88z',
        ],
        'linkedin' => [
            'setting' => 'linkedin_url',
            'label' => 'LinkedIn',
            'icon' => 'M20.45 20.45h-3.56v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.35V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 110-4.13 2.06 2.06 0 010 4.13zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.73V1.73C24 .77 23.2 0 22.22 0z',
        ],
        'tripadvisor' => [
            'setting' => 'tripadvisor_url',
            'label' => 'TripAdvisor',
            'icon' => 'M12 4.5C8.24 4.5 4.97 5.8 2.6 7.9H0l2.03 2.2A5.47 5.47 0 006.5 18.6a5.45 5.45 0 004.03-1.77L12 18.43l1.47-1.6a5.45 5.45 0 004.03 1.77 5.47 5.47 0 004.47-8.5L24 7.9h-2.6C19.03 5.8 15.76 4.5 12 4.5zM6.5 16.6a3.47 3.47 0 110-6.94 3.47 3.47 0 010 6.94zm11 0a3.47 3.47 0 110-6.94 3.47 3.47 0 010 6.94zM6.5 11.5a1.63 1.63 0 100 3.26 1.63 1.63 0 000-3.26zm11 0a1.63 1.63 0 100 3.26 1.63 1.63 0 000-3.26zM12 6.5c1.86 0 3.6.42 5.08 1.17A5.47 5.47 0 0012 13.12a5.47 5.47 0 00-5.08-5.45A11.2 11.2 0 0112 6.5z',
        ],
        'google' => [
            'setting' => 'google_url',
            'label' => 'Google',
            'icon' => 'M21.35 11.1H12v2.98h5.35c-.23 1.4-1.65 4.1-5.35 4.1-3.22 0-5.85-2.67-5.85-5.96S8.78 6.26 12 6.26c1.83 0 3.06.78 3.76 1.45l2.57-2.47C16.68 3.7 14.55 2.75 12 2.75 6.9 2.75 2.75 6.9 2.75 12s4.15 9.25 9.25 9.25c5.34 0 8.88-3.75 8.88-9.04 0-.61-.07-1.07-.15-1.53z',
        ],
        'youtube' => [
            'setting' => 'youtube_url',
            'label' => 'YouTube',
            'icon' => 'M23.5 6.19a3.02 3.02 0 00-2.12-2.14C19.5 3.55 12 3.55 12 3.55s-7.5 0-9.38.5A3.02 3.02 0 00.5 6.19C0 8.07 0 12 0 12s0 3.93.5 5.81a3.02 3.02 0 002.12 2.14c1.88.5 9.38.5 9.38.5s7.5 0 9.38-.5a3.02 3.02 0 002.12-2.14C24 15.93 24 12 24 12s0-3.93-.5-5.81zM9.55 15.57V8.43L15.82 12l-6.27 3.57z',
        ],
    ];

    /**
     * The networks with a link saved, in display order.
     *
     * @return array<string, array{label: string, url: string, icon: string}>
     */
    public static function all(): array
    {
        $links = [];

        foreach (self::NETWORKS as $key => $network) {
            $url = trim((string) Setting::get($network['setting']));

            if ($url !== '') {
                $links[$key] = ['label' => $network['label'], 'url' => $url, 'icon' => $network['icon']];
            }
        }

        return $links;
    }

    /**
     * @return array<int, string>
     */
    public static function settingKeys(): array
    {
        return array_column(self::NETWORKS, 'setting');
    }
}

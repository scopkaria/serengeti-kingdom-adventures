<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The super admin's switch that takes the whole site offline (public pages and the admin)
 * for everyone else, for example until an invoice is paid. Stored as settings, so saving
 * it also clears the server's page cache.
 */
class SiteLock
{
    public const DEFAULT_MESSAGE = 'This website is suspended until full payment is received. Please complete the payment to restore access.';

    public const HEADING = 'Full Payment Required';

    public static function isLocked(): bool
    {
        return filter_var(Setting::get('site_locked', false), FILTER_VALIDATE_BOOL);
    }

    public static function message(): string
    {
        return filled($message = Setting::get('site_lock_message')) ? (string) $message : self::DEFAULT_MESSAGE;
    }

    public static function lock(?string $message = null): void
    {
        Setting::set('site_lock_message', filled($message) ? trim($message) : null);
        Setting::set('site_locked', '1');
    }

    public static function unlock(): void
    {
        Setting::set('site_locked', '0');
    }
}

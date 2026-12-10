<?php

namespace App\Support;

use App\Models\Subscriber;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Who may download from the Resources page: a visitor who has subscribed with their name and
 * email. Their browser keeps a cookie holding the subscriber (encrypted by Laravel, so it
 * cannot be forged), which works while they stay subscribed.
 */
class ResourceAccess
{
    public const COOKIE = 'es_resources';

    public const LIFETIME_DAYS = 365;

    public static function cookie(Subscriber $subscriber): Cookie
    {
        return cookie(self::COOKIE, (string) $subscriber->id, self::LIFETIME_DAYS * 24 * 60);
    }

    public static function subscriber(Request $request): ?Subscriber
    {
        $id = $request->cookie(self::COOKIE);

        if (! is_string($id) || ! ctype_digit($id)) {
            return null;
        }

        return Subscriber::query()->active()->find((int) $id);
    }
}

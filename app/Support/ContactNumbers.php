<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Support\Str;

/**
 * The site's phone numbers, in display order. An optional overseas (US) contact number
 * comes first when one is set under Settings, and is then the WhatsApp number; otherwise
 * the Tanzania office number is the main number and takes WhatsApp. Both are editable
 * under Settings.
 */
class ContactNumbers
{
    public const US_DEFAULT = '';

    public const TANZANIA_DEFAULT = '+255 762 298 391';

    /**
     * @return array<int, array{country: string, flag: string, number: string, tel: string, whatsapp: bool, name: ?string, role: ?string, caption: string}>
     */
    public static function all(): array
    {
        $numbers = [];

        if ($us = Setting::get('us_phone', self::US_DEFAULT)) {
            $numbers[] = [
                'country' => __('USA'),
                'flag' => 'us',
                'number' => $us,
                'tel' => static::tel($us),
                'whatsapp' => true,
                'name' => Setting::get('us_contact_name') ?: null,
                'role' => filled(Setting::get('us_contact_role')) ? __((string) Setting::get('us_contact_role')) : null,
            ];
        }

        if ($tanzania = Setting::get('contact_phone', self::TANZANIA_DEFAULT)) {
            $numbers[] = [
                'country' => __('Tanzania'),
                'flag' => 'tz',
                'number' => $tanzania,
                'tel' => static::tel($tanzania),
                'whatsapp' => $numbers === [],
                'name' => null,
                'role' => __('Arusha office'),
            ];
        }

        // One translated caption per number, e.g. "Tanzania · Arusha office · Call or WhatsApp".
        return array_map(fn (array $number): array => $number + [
            'caption' => implode(' · ', array_filter([
                $number['country'],
                $number['name'] ? $number['name'].($number['role'] ? ', '.$number['role'] : '') : $number['role'],
                $number['whatsapp'] ? __('Call or WhatsApp') : null,
            ])),
        ], $numbers);
    }

    /**
     * @return array{country: string, flag: string, number: string, tel: string, whatsapp: bool, name: ?string, role: ?string}|null
     */
    public static function primary(): ?array
    {
        return static::all()[0] ?? null;
    }

    /**
     * A team member's phone for their profile popup: their own number if one is saved,
     * otherwise the US number when they are the named US contact.
     *
     * @return array{number: string, tel: string, flag: ?string, whatsapp: ?string}|null
     */
    public static function forTeamMember(TeamMember $member): ?array
    {
        $usNumber = Setting::get('us_phone', self::US_DEFAULT);
        $isUsContact = $usNumber && filled(Setting::get('us_contact_name')) && Str::lower(trim($member->name)) === Str::lower(trim((string) Setting::get('us_contact_name')));
        $number = $member->phone ?: ($isUsContact ? $usNumber : null);

        if (! $number) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $number);
        $isUsNumber = $digits === preg_replace('/\D/', '', (string) (Setting::get('us_phone', self::US_DEFAULT) ?: Setting::get('contact_phone', self::TANZANIA_DEFAULT)));

        return [
            'number' => $number,
            'tel' => static::tel($number),
            'flag' => match (true) {
                str_starts_with($digits, '1') => 'us',
                str_starts_with($digits, '255') => 'tz',
                default => null,
            },
            'whatsapp' => $isUsNumber ? static::whatsappUrl(__('Hello :name, I would like to plan a safari.', ['name' => $member->name])) : null,
        ];
    }

    public static function whatsappUrl(?string $message = null): string
    {
        $number = Setting::get('us_phone', self::US_DEFAULT) ?: Setting::get('contact_phone', self::TANZANIA_DEFAULT);

        return 'https://wa.me/'.preg_replace('/\D/', '', (string) $number)
            .($message ? '?text='.rawurlencode($message) : '');
    }

    public static function tel(string $number): string
    {
        return 'tel:+'.preg_replace('/\D/', '', $number);
    }
}

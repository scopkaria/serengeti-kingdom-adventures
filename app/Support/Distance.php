<?php

namespace App\Support;

/**
 * Distances in kilometres and miles. Content is written in kilometres; visitors see both,
 * in the number style of their language ("28 km (17 mi)", "6.7 km (4.2 mi)",
 * "6,7 km (4,2 mi)").
 */
class Distance
{
    public const MILES_PER_KM = 0.621371;

    /**
     * Miles for a distance in km: one decimal under 10 miles, whole miles above.
     */
    public static function miles(float $km, ?string $locale = null): string
    {
        $miles = $km * self::MILES_PER_KM;

        return static::format($miles, $miles < 10 ? 1 : 0, $locale);
    }

    /**
     * A number in the current language's style, without a trailing ".0".
     */
    public static function format(float $value, int $decimals, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        [$decimal, $thousands] = match ($locale) {
            'fr' => [',', "\u{202F}"],
            'de', 'es' => [',', '.'],
            default => ['.', ','],
        };

        $formatted = number_format($value, $decimals, $decimal, $thousands);

        return $decimals > 0 ? preg_replace('/'.preg_quote($decimal, '/').'0+$/', '', $formatted) : $formatted;
    }

    /**
     * "28 km / 17 mi"
     */
    public static function both(float $km, ?string $locale = null): string
    {
        return static::format($km, 1, $locale).' km / '.static::miles($km, $locale).' mi';
    }

    /**
     * Adds miles after every distance in kilometres in the visible text of a piece of HTML
     * ("28 km" becomes "28 km (17 mi)"; "5–7 km" becomes "5–7 km (3.1–4.3 mi)"), unless the
     * miles are already given. Speeds (km/h) and areas (km²) are left alone.
     */
    public static function annotate(string $html, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return VisibleText::map($html, fn (string $text, string $after) => static::annotateText($text, $after, $locale));
    }

    protected static function annotateText(string $text, string $after, string $locale): string
    {
        if (! preg_match('/\d/', $text)) {
            return $text;
        }

        $number = '\d{1,3}(?:[,.\x{202F}\x{00A0} ]\d{3})+(?:[.,]\d+)?|\d+(?:[.,]\d+)?';
        $unit = 'km|kilom(?:e|è|é)t(?:re|er|ro)s?|Kilometern?|kilómetros?';
        $pattern = '/(?<![\d.,\x{202F}\x{00A0}])(?:('.$number.')\s?[–-]\s?)?('.$number.')(?:\s|\x{00A0}|\x{202F}|&nbsp;)?('.$unit.')(?![\/²\w])/u';

        return preg_replace_callback($pattern, function (array $match) use ($text, $after, $locale): string {
            $offset = $match[0][1] + strlen($match[0][0]);
            $rest = html_entity_decode(substr($text, $offset).$after, ENT_QUOTES | ENT_HTML5);

            // Already followed by the distance in miles ("21 km / 13 mi", "21 km (13 miles)").
            if (preg_match('/^\s*[\/(·|–-]?\s*(?:about\s+|environ\s+|etwa\s+|unos?\s+)?[\d.,\x{202F}\x{00A0} ]+\s?(mi|miles?|Meilen|millas?)\b/iu', $rest)) {
                return $match[0][0];
            }

            $to = static::toFloat($match[2][0], $locale);

            if ($to <= 0) {
                return $match[0][0];
            }

            $miles = static::miles($to, $locale);

            if (isset($match[1]) && $match[1][1] !== -1 && $match[1][0] !== '') {
                $miles = static::miles(static::toFloat($match[1][0], $locale), $locale).'–'.$miles;
            }

            return $match[0][0].' ('.$miles.' mi)';
        }, $text, flags: PREG_OFFSET_CAPTURE);
    }

    /**
     * Reads "1,200", "1.200", "1 200", "6.7" or "6,7" as written in the given language.
     */
    protected static function toFloat(string $number, string $locale): float
    {
        $number = (string) preg_replace('/[\x{202F}\x{00A0} ]/u', '', $number);
        $decimal = $locale === 'en' ? '.' : ',';
        $thousands = $decimal === '.' ? ',' : '.';

        // "1,200" (English) or "1.200" (German): a separator before groups of three digits.
        if (preg_match('/^\d{1,3}(?:'.preg_quote($thousands, '/').'\d{3})+(?:'.preg_quote($decimal, '/').'\d+)?$/', $number)) {
            $number = str_replace($thousands, '', $number);
        }

        return (float) str_replace(',', '.', $number);
    }
}

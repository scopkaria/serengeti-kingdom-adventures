<?php

namespace App\Support;

/**
 * Heights in metres and feet. Mountain content is written in metres; visitors see both,
 * in the number style of their language ("5,895 m (19,341 ft)", "5 895 m (19 341 ft)",
 * "5.895 m (19.341 ft)").
 */
class Altitude
{
    public const FEET_PER_METRE = 3.28084;

    public static function feet(int|float $metres): int
    {
        return (int) round($metres * self::FEET_PER_METRE);
    }

    /**
     * A whole number in the current language's style.
     */
    public static function number(int $value, ?string $locale = null): string
    {
        $separator = match ($locale ?? app()->getLocale()) {
            'fr' => "\u{202F}",
            'de', 'es' => '.',
            default => ',',
        };

        return number_format($value, 0, '', $separator);
    }

    /**
     * "5,895 m / 19,341 ft"
     */
    public static function both(int $metres, ?string $locale = null): string
    {
        return static::number($metres, $locale).' m / '.static::number(static::feet($metres), $locale).' ft';
    }

    /**
     * Adds the height in feet after every height in metres in a piece of HTML ("2,100 m"
     * becomes "2,100 m (6,890 ft)"; a range "3,000–4,000 m" becomes "3,000–4,000 m
     * (9,843–13,123 ft)"). Only visible text is changed, never tags, attributes, scripts
     * or drawings, and a height that already shows its feet is left alone. Small values
     * (under 100 m, e.g. a pool) are not heights and are left alone too.
     */
    public static function annotate(string $html, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return VisibleText::map($html, fn (string $text, string $after) => static::annotateText($text, $after, $locale));
    }

    /**
     * @param  string  $after  visible text that follows this piece (to spot feet given just after it)
     */
    protected static function annotateText(string $text, string $after, string $locale): string
    {
        $number = '\d{1,3}(?:[,.\x{202F}\x{00A0} ]\d{3})+|\d{3,4}';
        $pattern = '/(?<![\d.,\x{202F}\x{00A0}])(?:('.$number.')\s?[–-]\s?)?('.$number.')(\s|\x{00A0}|\x{202F}|&nbsp;)?m\b/u';

        return preg_replace_callback($pattern, function (array $match) use ($text, $after, $locale): string {
            $offset = $match[0][1] + strlen($match[0][0]);
            $rest = substr($text, $offset).$after;

            // Already followed by the height in feet ("5,895 m / 19,341 ft", "5,895 m (19,341 ft)").
            if (preg_match('/^\s*[\/(·|–-]?\s*[\d.,\x{202F}\x{00A0} ]+\s?(ft|feet|pieds|Fuß|pies)\b/iu', html_entity_decode($rest, ENT_QUOTES | ENT_HTML5))) {
                return $match[0][0];
            }

            $to = static::toInt($match[2][0]);

            if ($to < 100) {
                return $match[0][0];
            }

            $feet = static::number(static::feet($to), $locale);

            if (isset($match[1]) && $match[1][1] !== -1 && $match[1][0] !== '') {
                $feet = static::number(static::feet(static::toInt($match[1][0])), $locale).'–'.$feet;
            }

            return $match[0][0].' ('.$feet.' ft)';
        }, $text, flags: PREG_OFFSET_CAPTURE);
    }

    protected static function toInt(string $number): int
    {
        return (int) preg_replace('/\D/', '', $number);
    }
}

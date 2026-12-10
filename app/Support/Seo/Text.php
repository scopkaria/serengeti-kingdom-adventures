<?php

namespace App\Support\Seo;

use Illuminate\Support\Str;

/**
 * Splitting text into words and sentences, and matching a keyphrase in it.
 */
class Text
{
    /**
     * @return array<int, string>
     */
    public static function words(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+(?:[\'’\-][\p{L}\p{N}]+)*/u', $text, $matches);

        return $matches[0];
    }

    public static function wordCount(string $text): int
    {
        return count(static::words($text));
    }

    /**
     * Sentences of a text block: a sentence ends at . ! ? or … followed by a space and a
     * capital letter, digit or opening quote, so "e.g. the" or "5.895 m" do not split.
     *
     * @return array<int, string>
     */
    public static function sentences(string $block): array
    {
        $parts = preg_split('/(?<=[.!?…])["”»’)]*\s+(?=[\p{Lu}\p{N}"“«¿¡(])/u', trim($block)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $sentence) => static::wordCount($sentence) > 0));
    }

    /**
     * Lower case, accents folded and punctuation turned into spaces, for comparing phrases.
     */
    public static function normalize(string $text): string
    {
        $text = Str::ascii(mb_strtolower(str_replace(['’', '‘'], "'", $text)));

        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9]+/', ' ', $text)));
    }

    /**
     * The words of a keyphrase that carry meaning (function words dropped, unless the
     * phrase is nothing but function words).
     *
     * @return array<int, string>
     */
    public static function contentWords(string $keyphrase, Language $language): array
    {
        $words = explode(' ', static::normalize($keyphrase));
        $functionWords = array_map(fn (string $word) => static::normalize($word), $language->functionWords());
        $content = array_values(array_diff($words, $functionWords, ['']));

        return $content ?: array_values(array_filter($words));
    }

    /**
     * How often the keyphrase appears in a text, as a phrase. Each word may carry a short
     * ending (plural, "-s", "-es"), so "safari tour" also matches "safari tours".
     */
    public static function countPhrase(string $text, string $keyphrase): int
    {
        $words = array_filter(explode(' ', static::normalize($keyphrase)));

        if (! $words) {
            return 0;
        }

        $pattern = '/\b'.implode('\s+', array_map(fn (string $word) => preg_quote($word, '/').'[a-z]{0,2}', $words)).'\b/';

        return preg_match_all($pattern, static::normalize($text));
    }

    public static function startsWithPhrase(string $text, string $keyphrase): bool
    {
        $words = array_filter(explode(' ', static::normalize($keyphrase)));
        $pattern = '/^'.implode('\s+', array_map(fn (string $word) => preg_quote($word, '/').'[a-z]{0,2}', $words)).'\b/';

        return $words && preg_match($pattern, static::normalize($text));
    }

    /**
     * Whether every given word appears in the text (with the same short-ending allowance).
     *
     * @param  array<int, string>  $words  normalized words
     */
    public static function containsAllWords(string $text, array $words): bool
    {
        if (! $words) {
            return false;
        }

        $normalized = static::normalize($text);

        foreach ($words as $word) {
            if (! preg_match('/\b'.preg_quote($word, '/').'[a-z]{0,2}\b/', $normalized)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The share (0–1) of the given words that appear in the text.
     *
     * @param  array<int, string>  $words  normalized words
     */
    public static function shareOfWords(string $text, array $words): float
    {
        if (! $words) {
            return 0.0;
        }

        $normalized = static::normalize($text);
        $found = count(array_filter($words, fn (string $word) => (bool) preg_match('/\b'.preg_quote($word, '/').'[a-z]{0,2}\b/', $normalized)));

        return $found / count($words);
    }

    /**
     * Whether every word appears in the text, or the keyphrase appears in it as a phrase.
     */
    public static function mentions(string $text, string $keyphrase, Language $language): bool
    {
        return static::countPhrase($text, $keyphrase) > 0 || static::containsAllWords($text, static::contentWords($keyphrase, $language));
    }

    /**
     * Width of a text in pixels as Google shows a title in search results (Arial, 20px).
     */
    public static function titleWidth(string $title): float
    {
        $width = 0.0;

        foreach (mb_str_split(Str::ascii($title)) as $character) {
            $width += self::ARIAL_WIDTHS[$character] ?? 556;
        }

        return $width * 20 / 1000;
    }

    /**
     * Arial glyph widths in 1/1000 em.
     */
    protected const ARIAL_WIDTHS = [
        ' ' => 278, '!' => 278, '"' => 355, '#' => 556, '$' => 556, '%' => 889, '&' => 667, "'" => 191, '(' => 333, ')' => 333,
        '*' => 389, '+' => 584, ',' => 278, '-' => 333, '.' => 278, '/' => 278, ':' => 278, ';' => 278, '<' => 584, '=' => 584,
        '>' => 584, '?' => 556, '@' => 1015, '[' => 278, ']' => 278, '_' => 556, '|' => 260, '~' => 584,
        '0' => 556, '1' => 556, '2' => 556, '3' => 556, '4' => 556, '5' => 556, '6' => 556, '7' => 556, '8' => 556, '9' => 556,
        'A' => 667, 'B' => 667, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611, 'G' => 778, 'H' => 722, 'I' => 278, 'J' => 500,
        'K' => 667, 'L' => 556, 'M' => 833, 'N' => 722, 'O' => 778, 'P' => 667, 'Q' => 778, 'R' => 722, 'S' => 667, 'T' => 611,
        'U' => 722, 'V' => 667, 'W' => 944, 'X' => 667, 'Y' => 667, 'Z' => 611,
        'a' => 556, 'b' => 556, 'c' => 500, 'd' => 556, 'e' => 556, 'f' => 278, 'g' => 556, 'h' => 556, 'i' => 222, 'j' => 222,
        'k' => 500, 'l' => 222, 'm' => 833, 'n' => 556, 'o' => 556, 'p' => 556, 'q' => 556, 'r' => 333, 's' => 500, 't' => 278,
        'u' => 556, 'v' => 500, 'w' => 722, 'x' => 500, 'y' => 500, 'z' => 500,
    ];
}

<?php

namespace App\Support;

/**
 * Rewrites only the visible text of a piece of HTML: never tags, attributes, scripts,
 * styles, drawings, form fields or the page head.
 */
class VisibleText
{
    /**
     * Elements whose text is never changed.
     *
     * @var array<int, string>
     */
    public const SKIPPED_ELEMENTS = ['script', 'style', 'svg', 'textarea', 'head', 'title', 'code', 'pre'];

    /**
     * @param  callable(string $text, string $after): string  $rewrite  gets each piece of text and
     *                                                                  the visible text just after it
     */
    public static function map(string $html, callable $rewrite): string
    {
        $tokens = preg_split('/(<[^>]*>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];
        $skipping = null;
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if ($token === '') {
                continue;
            }

            if ($token[0] === '<') {
                if ($skipping === null && preg_match('/^<('.implode('|', self::SKIPPED_ELEMENTS).')\b/i', $token, $match) && ! str_ends_with($token, '/>')) {
                    $skipping = strtolower($match[1]);
                } elseif ($skipping !== null && preg_match('/^<\/'.preg_quote($skipping, '/').'\s*>/i', $token)) {
                    $skipping = null;
                }

                continue;
            }

            if ($skipping === null) {
                $tokens[$i] = $rewrite($token, static::following($tokens, $i));
            }
        }

        return implode('', $tokens);
    }

    /**
     * @param  array<int, string>  $tokens
     */
    protected static function following(array $tokens, int $index): string
    {
        $text = '';

        // Indentation between tags (a table cell after a cell) counts as one space, so the
        // look-ahead still reaches the next words.
        for ($i = $index + 1; $i < count($tokens) && mb_strlen($text) < 40; $i++) {
            if ($tokens[$i] === '' || $tokens[$i][0] === '<') {
                continue;
            }

            $text .= trim($tokens[$i]) === '' ? ($text === '' || str_ends_with($text, ' ') ? '' : ' ') : $tokens[$i];
        }

        return $text;
    }
}

<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Whether a record's content exists in a language: its title (name or title) and its
 * main text. Used by the admin lists and dashboard to show what is still in English only.
 */
class Translations
{
    /**
     * The fields that must be filled for a page to count as translated.
     *
     * @var array<int, string>
     */
    protected const TITLE_FIELDS = ['name', 'title'];

    /**
     * @var array<int, string>
     */
    protected const TEXT_FIELDS = ['overview', 'description', 'body', 'summary'];

    public static function isComplete(Model $record, string $locale): bool
    {
        if ($locale === Locales::default()) {
            return true;
        }

        return collect(static::fieldsOf($record))->every(
            fn (string $field) => filled($record->getTranslation($field, $locale, false))
                || blank($record->getTranslation($field, Locales::default(), false)),
        );
    }

    /**
     * The languages a record is (fully) translated into, besides the main one.
     *
     * @return array<string, bool> locale => translated
     */
    public static function statusOf(Model $record): array
    {
        $status = [];

        foreach (array_keys(Locales::all()) as $locale) {
            if ($locale !== Locales::default()) {
                $status[$locale] = static::isComplete($record, $locale);
            }
        }

        return $status;
    }

    /**
     * @return array<int, string>
     */
    protected static function fieldsOf(Model $record): array
    {
        $translatable = method_exists($record, 'getTranslatableAttributes') ? $record->getTranslatableAttributes() : [];
        $title = array_values(array_intersect(static::TITLE_FIELDS, $translatable));
        $text = array_values(array_intersect(static::TEXT_FIELDS, $translatable));

        return [...array_slice($title, 0, 1), ...array_slice($text, 0, 1)];
    }
}

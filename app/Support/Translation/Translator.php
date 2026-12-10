<?php

namespace App\Support\Translation;

interface Translator
{
    /**
     * Translate a set of English strings (plain text or HTML) into a target language.
     *
     * @param  array<string, string>  $strings  key => English text
     * @return array<string, string> the same keys => translated text
     *
     * @throws TranslationFailed
     */
    public function translate(array $strings, string $targetLocale): array;
}

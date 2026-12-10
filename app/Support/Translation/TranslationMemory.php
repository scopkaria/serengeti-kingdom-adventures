<?php

namespace App\Support\Translation;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Translates content from a stored translation memory (English segment => translation),
 * shipped in database/translations/{locale}.json. Text is matched block by block (each
 * paragraph, heading, list item, FAQ question…), so the original markup is kept exactly
 * and only the words change. A value is only translated when every one of its segments is
 * known, so a page is never left half in English.
 */
class TranslationMemory
{
    protected const BLOCKS = ['p', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'summary', 'dt', 'dd', 'td', 'th', 'figcaption', 'blockquote', 'ul', 'ol', 'details', 'section', 'div', 'table', 'tbody', 'thead', 'tr', 'dl', 'article', 'figure'];

    /**
     * @param  array<string, string>  $memory  normalised English segment => translation
     */
    public function __construct(protected array $memory) {}

    public static function forLocale(string $locale): self
    {
        $path = database_path("translations/{$locale}.json");
        $entries = is_file($path) ? (array) json_decode((string) file_get_contents($path), true) : [];
        $memory = [];

        foreach ($entries as $english => $translation) {
            if (is_string($translation) && $translation !== '') {
                $memory[static::normalize($english)] = $translation;
            }
        }

        return new self($memory);
    }

    /**
     * Translate a value (string, HTML or nested array of them). Returns null when any
     * segment is missing from the memory.
     */
    public function translate(mixed $value): mixed
    {
        $missing = [];
        $result = $this->walk($value, $missing);

        return $missing === [] ? $result : null;
    }

    /**
     * The English segments of a value that the memory does not know yet.
     *
     * @return array<int, string>
     */
    public function missing(mixed $value): array
    {
        $missing = [];
        $this->walk($value, $missing);

        return array_values(array_unique($missing));
    }

    /**
     * Every English segment of a value, as stored in the memory files.
     *
     * @return array<int, string>
     */
    public static function segments(mixed $value): array
    {
        $collector = new self([]);

        return $collector->missing($value);
    }

    /**
     * @param  array<int, string>  $missing
     */
    protected function walk(mixed $value, array &$missing): mixed
    {
        if (is_array($value)) {
            $result = [];

            foreach ($value as $key => $item) {
                $result[$key] = in_array($key, ['day', 'altitude', 'distance', 'hours'], true) ? $item : $this->walk($item, $missing);
            }

            return $result;
        }

        if (! is_string($value) || ! preg_match('/\p{L}/u', strip_tags($value))) {
            return $value;
        }

        if (! preg_match('/<(p|li|h[1-6]|ul|ol|details|summary|section|div|table|br|blockquote)\b/i', $value)) {
            return $this->segment($value, $missing);
        }

        return $this->translateHtml($value, $missing);
    }

    /**
     * @param  array<int, string>  $missing
     */
    protected function translateHtml(string $html, array &$missing): string
    {
        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $body = $document->getElementsByTagName('body')->item(0);

        $this->translateChildren($body, $missing);

        $out = '';

        foreach (iterator_to_array($body->childNodes) as $child) {
            $out .= $document->saveHTML($child);
        }

        return $out;
    }

    /**
     * @param  array<int, string>  $missing
     */
    protected function translateChildren(DOMNode $parent, array &$missing): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof DOMText) {
                if (trim($child->textContent) !== '' && preg_match('/\p{L}/u', $child->textContent)) {
                    $translated = $this->segment(htmlspecialchars($child->textContent, ENT_NOQUOTES), $missing);
                    $child->parentNode->replaceChild($child->ownerDocument->createTextNode(html_entity_decode(strip_tags($translated), ENT_QUOTES | ENT_HTML5, 'UTF-8')), $child);
                }

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            if ($this->isLeafBlock($child)) {
                $inner = $this->innerHtml($child);

                if (preg_match('/\p{L}/u', strip_tags($inner))) {
                    $this->replaceInner($child, $this->segment($inner, $missing));
                }

                continue;
            }

            $this->translateChildren($child, $missing);
        }
    }

    protected function isLeafBlock(DOMElement $element): bool
    {
        if (! in_array(strtolower($element->tagName), static::BLOCKS, true)) {
            return false;
        }

        foreach ($element->getElementsByTagName('*') as $descendant) {
            if (in_array(strtolower($descendant->tagName), static::BLOCKS, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $missing
     */
    protected function segment(string $english, array &$missing): string
    {
        $key = static::normalize($english);

        if ($key === '' || ! preg_match('/\p{L}/u', strip_tags($key))) {
            return $english;
        }

        if (isset($this->memory[$key])) {
            return $this->memory[$key];
        }

        // Lines separated by <br> (old WordPress lists) are translated one by one.
        if (str_contains($key, '<br>')) {
            return implode('<br>', array_map(fn (string $line) => $this->segment($line, $missing), explode('<br>', $key)));
        }

        // Text wholly wrapped in one inline tag ("<strong>Visas</strong>") is matched without it.
        if (preg_match('/^<(strong|b|em|i|u|span)\b([^>]*)>(.*)<\/\1>$/su', $key, $wrapper) && ! str_contains($wrapper[3], "</{$wrapper[1]}>")) {
            return "<{$wrapper[1]}{$wrapper[2]}>".$this->segment($wrapper[3], $missing)."</{$wrapper[1]}>";
        }

        // Numbered or lettered headings ("3. Payment Terms", "A. Booking (1–20)") keep their
        // numbering and translate the words.
        if (preg_match('/^((?:[A-Z]|\d{1,3})[.)]\s+)(.+?)(\s*\(\s*\d+\s*\D{1,3}\s*\d+\s*\))?$/u', $key, $parts)) {
            $text = static::normalize($parts[2]);

            if (isset($this->memory[$text])) {
                return $parts[1].$this->memory[$text].($parts[3] ?? '');
            }

            $missing[] = $text;

            return $english;
        }

        $missing[] = $key;

        return $english;
    }

    public static function normalize(string $text): string
    {
        $text = preg_replace('/\s+/u', ' ', $text);
        $text = preg_replace('/\s*(<br\s*\/?>)\s*/i', '<br>', $text);

        return trim($text);
    }

    protected function innerHtml(DOMElement $element): string
    {
        $html = '';

        foreach (iterator_to_array($element->childNodes) as $child) {
            $html .= $element->ownerDocument->saveHTML($child);
        }

        return $html;
    }

    protected function replaceInner(DOMElement $element, string $html): void
    {
        while ($element->firstChild) {
            $element->removeChild($element->firstChild);
        }

        $fragment = new DOMDocument;
        libxml_use_internal_errors(true);
        $fragment->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        foreach (iterator_to_array($fragment->getElementsByTagName('body')->item(0)->childNodes) as $child) {
            $element->appendChild($element->ownerDocument->importNode($child, true));
        }
    }
}

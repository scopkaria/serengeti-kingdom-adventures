<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Support\Str;

/**
 * Turns a CMS page body into structure the text-page layouts can render: an intro,
 * titled sections (for a table of contents) and, for FAQ pages, categorised questions.
 *
 * Much of the content was imported from the old WordPress site, where list items and
 * sentences were often marked up as <h2> headings and FAQ/guide blocks as <details>.
 * This cleans that up at render time, so the stored content is never modified.
 */
class PageDocument
{
    /**
     * @param  array<int, array{id: string, number: ?string, title: string, html: string}>  $sections
     * @param  array<int, array{id: string, title: string, items: array<int, array{question: string, answer: string}>}>  $faqCategories
     */
    public function __construct(
        public string $intro = '',
        public array $sections = [],
        public array $faqCategories = [],
    ) {}

    /**
     * The text of the paragraph a page body opens with (its lead), or null.
     */
    public static function lead(?string $html): ?string
    {
        if (! preg_match('/^\s*<p\b[^>]*>(.*?)<\/p>/s', (string) $html, $match)) {
            return null;
        }

        $text = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5));

        return $text !== '' ? $text : null;
    }

    /**
     * A page body without its lead paragraph, when more text follows it (for layouts that
     * show the lead separately).
     */
    public static function withoutLead(?string $html): string
    {
        $rest = preg_replace('/^\s*<p\b[^>]*>.*?<\/p>/s', '', (string) $html, 1);

        return trim(strip_tags((string) $rest)) !== '' ? (string) $rest : (string) $html;
    }

    public static function fromHtml(?string $html, string $pageTitle): self
    {
        $nodes = static::topLevelNodes((string) $html);

        $questionCount = count(array_filter($nodes, fn (DOMNode $node) => $node instanceof DOMElement
            && $node->tagName === 'details'
            && $node->getElementsByTagName('summary')->length > 0));

        if ($questionCount >= 3) {
            return static::parseFaq($nodes);
        }

        return static::parseDocument($nodes, $pageTitle);
    }

    public function isFaq(): bool
    {
        return $this->faqCategories !== [];
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    public function allQuestions(): array
    {
        return array_merge(...array_column($this->faqCategories, 'items') ?: [[]]);
    }

    /**
     * @param  array<int, DOMNode>  $nodes
     */
    protected static function parseFaq(array $nodes): self
    {
        $intro = '';
        $categories = [];
        $current = null;

        $startCategory = function (string $title) use (&$categories, &$current): void {
            $title = static::cleanCategoryTitle($title);
            $categories[] = ['id' => Str::slug($title) ?: 'questions', 'title' => $title, 'items' => []];
            $current = array_key_last($categories);
        };

        foreach ($nodes as $node) {
            if ($node instanceof DOMElement && $node->tagName === 'details' && ($summary = $node->getElementsByTagName('summary')->item(0))) {
                $question = static::text($summary);
                $summary->parentNode->removeChild($summary);

                if ($current === null) {
                    $startCategory('General Questions');
                }

                $categories[$current]['items'][] = ['question' => $question, 'answer' => trim(static::innerHtml($node))];

                continue;
            }

            // Category labels such as "A. Booking & Reservations (1–20)", either as a
            // heading or as one line of a <br>-separated paragraph.
            $lines = $node instanceof DOMElement
                ? preg_split('/\n+/', trim(str_replace(["\r"], '', static::textWithBreaks($node))))
                : [trim($node->textContent)];

            $matched = false;

            foreach ($lines as $line) {
                if (preg_match('/^[A-Z][\.\)]\s+\S/u', $line) || ($node instanceof DOMElement && in_array($node->tagName, ['h2', 'h3'], true) && count($lines) === 1)) {
                    $startCategory($line);
                    $matched = true;
                }
            }

            if (! $matched && $current === null && $node instanceof DOMElement && $node->tagName === 'p' && ! str_contains(Str::lower($node->textContent), 'frequently asked questions')) {
                $intro .= static::outerHtml($node);
            }
        }

        $categories = array_values(array_filter($categories, fn (array $category) => $category['items'] !== []));

        return new self(intro: $intro, faqCategories: static::uniqueIds($categories));
    }

    /**
     * @param  array<int, DOMNode>  $nodes
     */
    protected static function parseDocument(array $nodes, string $pageTitle): self
    {
        $intro = '';
        $sections = [];
        $buffer = '';
        $listItems = [];

        $flushList = function () use (&$buffer, &$listItems): void {
            if ($listItems !== []) {
                $buffer .= '<ul>'.implode('', array_map(fn (string $item) => "<li>{$item}</li>", $listItems)).'</ul>';
                $listItems = [];
            }
        };

        $flushSection = function () use (&$buffer, &$sections, &$intro, $flushList): void {
            $flushList();

            if ($sections === []) {
                $intro .= $buffer;
            } else {
                $sections[array_key_last($sections)]['html'] .= $buffer;
            }

            $buffer = '';
        };

        foreach ($nodes as $index => $node) {
            // Guide-style blocks: <details><h2>Title</h2>…</details> become full sections.
            if ($node instanceof DOMElement && $node->tagName === 'details' && ($heading = static::firstHeading($node))) {
                $flushSection();
                $title = static::text($heading);
                $heading->parentNode->removeChild($heading);
                $sections[] = static::section($title, static::wrapLooseText(static::innerHtml($node)));

                continue;
            }

            if ($node instanceof DOMElement && in_array($node->tagName, ['h2', 'h3', 'h4'], true)) {
                $text = static::text($node);

                // A leading heading that just repeats the page title ("Terms & Conditions – Serengeti Kingdom Adventures").
                if ($index === 0 && (str_contains(Str::lower($text), Str::lower($pageTitle)) || str_contains($text, ' – '))) {
                    continue;
                }

                if (static::isSectionHeading($text)) {
                    $flushSection();
                    $sections[] = static::section($text, '');

                    continue;
                }

                // Sentences marked up as headings: a lead-in ("…the following:") or a list item.
                if (Str::endsWith($text, ':')) {
                    $flushList();
                    $buffer .= '<p><strong>'.e($text).'</strong></p>';
                } else {
                    $listItems[] = e($text);
                }

                continue;
            }

            $flushList();
            $buffer .= $node instanceof DOMText ? '<p>'.e(trim($node->textContent)).'</p>' : static::outerHtml($node);
        }

        $flushSection();

        return new self(intro: $intro, sections: static::uniqueIds($sections));
    }

    protected static function isSectionHeading(string $text): bool
    {
        if (preg_match('/^\d+[\.\)]\s+\S/u', $text)) {
            return true;
        }

        return mb_strlen($text) <= 70 && ! preg_match('/[\.:;,]$/u', $text);
    }

    /**
     * @return array{id: string, number: ?string, title: string, html: string}
     */
    protected static function section(string $title, string $html): array
    {
        $number = preg_match('/^(\d+)[\.\)]\s+/u', $title, $match) ? $match[1] : null;
        $title = trim(preg_replace('/^\d+[\.\)]\s+/u', '', $title));

        return ['id' => Str::slug($title) ?: 'section', 'number' => $number, 'title' => $title, 'html' => $html];
    }

    protected static function cleanCategoryTitle(string $title): string
    {
        $title = preg_replace('/^[A-Z][\.\)]\s+/u', '', trim($title));
        $title = preg_replace('/\s*\(\s*\d+\s*\D{1,3}\s*\d+\s*\)\s*$/u', '', $title);

        return trim($title) ?: 'Questions';
    }

    /**
     * @template T of array{id: string}
     *
     * @param  array<int, T>  $items
     * @return array<int, T>
     */
    protected static function uniqueIds(array $items): array
    {
        $seen = [];

        foreach ($items as &$item) {
            $id = $item['id'];
            $seen[$id] = ($seen[$id] ?? 0) + 1;

            if ($seen[$id] > 1) {
                $item['id'] = "{$id}-{$seen[$id]}";
            }
        }

        return $items;
    }

    /**
     * @return array<int, DOMNode>
     */
    protected static function topLevelNodes(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }

        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $document->getElementsByTagName('body')->item(0);
        $nodes = [];

        $collect = function (DOMNode $parent) use (&$collect, &$nodes): void {
            foreach (iterator_to_array($parent->childNodes) as $child) {
                // Unwrap generic containers so their children are treated as top-level blocks.
                if ($child instanceof DOMElement && in_array($child->tagName, ['section', 'div', 'article'], true)) {
                    $collect($child);

                    continue;
                }

                if ($child instanceof DOMText && trim($child->textContent) === '') {
                    continue;
                }

                $nodes[] = $child;
            }
        };

        $collect($root);

        return $nodes;
    }

    protected static function firstHeading(DOMElement $element): ?DOMElement
    {
        foreach (['h2', 'h3', 'h4'] as $tag) {
            if ($heading = $element->getElementsByTagName($tag)->item(0)) {
                return $heading;
            }
        }

        return null;
    }

    protected static function wrapLooseText(string $html): string
    {
        $nodes = static::topLevelNodes($html);

        return implode('', array_map(
            fn (DOMNode $node) => $node instanceof DOMText ? '<p>'.e(trim($node->textContent)).'</p>' : static::outerHtml($node),
            $nodes,
        ));
    }

    protected static function text(DOMNode $node): string
    {
        return trim(preg_replace('/\s+/u', ' ', $node->textContent));
    }

    protected static function textWithBreaks(DOMElement $element): string
    {
        $html = preg_replace('/<br\s*\/?>/i', "\n", static::innerHtml($element));

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    protected static function innerHtml(DOMNode $node): string
    {
        return implode('', array_map(fn (DOMNode $child) => $node->ownerDocument->saveHTML($child), iterator_to_array($node->childNodes)));
    }

    protected static function outerHtml(DOMNode $node): string
    {
        return $node->ownerDocument->saveHTML($node);
    }
}

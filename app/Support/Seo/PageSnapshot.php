<?php

namespace App\Support\Seo;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * What a search engine reads from a rendered page: the head tags (title, description,
 * canonical, robots, share image) and the page's own content inside <main>, without the
 * menus, forms, scripts and the repeated "related" cards marked data-seo-ignore.
 */
class PageSnapshot
{
    public string $title = '';

    public ?string $metaDescription = null;

    public ?string $canonical = null;

    public ?string $robots = null;

    public ?string $ogImage = null;

    /** @var array<int, string> */
    public array $h1 = [];

    /** @var array<int, string> the subtitle text next to the H1 (the page header) */
    public array $heroTexts = [];

    /** @var array<int, string> h2 and h3 headings, in order */
    public array $subheadings = [];

    /**
     * The content's blocks in reading order: headings and text blocks (paragraphs, list
     * items, quotes, table cells).
     *
     * @var array<int, array{tag: string, text: string}>
     */
    public array $blocks = [];

    /** @var array<int, array{src: string, alt: string|null}> content images (decorative ones left out) */
    public array $images = [];

    /** @var array<int, array{href: string, internal: bool, nofollow: bool}> */
    public array $links = [];

    protected const BLOCK_TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'li', 'blockquote', 'dt', 'dd', 'td', 'th', 'figcaption'];

    /**
     * Containers whose own loose text (not wrapped in a paragraph) is read as a block.
     */
    protected const CONTAINER_TAGS = ['div', 'section', 'article'];

    protected const REMOVED = '//script | //style | //noscript | //template | //svg | //form | //nav | //button | //select | //iframe | //*[@data-seo-ignore] | //*[@hidden]';

    public function __construct(public readonly string $url) {}

    public static function fromHtml(string $html, string $url): self
    {
        $snapshot = new self($url);

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($document);

        $snapshot->title = static::clean($xpath->evaluate('string(//head/title)'));
        $snapshot->metaDescription = static::attribute($xpath, '//meta[@name="description"]', 'content');
        $snapshot->canonical = static::attribute($xpath, '//link[@rel="canonical"]', 'href');
        $snapshot->robots = static::attribute($xpath, '//meta[@name="robots"]', 'content');
        $snapshot->ogImage = static::attribute($xpath, '//meta[@property="og:image"]', 'content');

        foreach (iterator_to_array($xpath->query(self::REMOVED)) as $node) {
            $node->parentNode?->removeChild($node);
        }

        // Text of neighbouring elements must not run together ("Tree-climbing lionsLions
        // that…"): add a space after every element that is not inline text formatting.
        foreach (iterator_to_array($xpath->query('//body//*[not(self::a or self::strong or self::b or self::em or self::i or self::u or self::sup or self::sub or self::small or self::mark or self::abbr)]')) as $element) {
            $element->parentNode?->insertBefore($document->createTextNode(' '), $element->nextSibling);
        }

        $root = $xpath->query('//main')->item(0) ?? $xpath->query('//body')->item(0);

        if ($root) {
            // Cards for other pages (related tours, posts…) are links, not this page's content.
            foreach (iterator_to_array($xpath->query('.//*[@data-seo-card]', $root)) as $card) {
                $snapshot->readLinks($xpath, $card, includeSelf: true);
                $card->parentNode?->removeChild($card);
            }

            $snapshot->readContent($xpath, $root);
        }

        return $snapshot;
    }

    protected function readContent(DOMXPath $xpath, DOMNode $root): void
    {
        $query = implode(' | ', array_map(fn (string $tag) => ".//{$tag}", [...self::BLOCK_TAGS, ...self::CONTAINER_TAGS]));

        foreach ($xpath->query($query, $root) as $element) {
            /** @var DOMElement $element */
            if ($this->isInsideBlock($element, $root)) {
                continue;
            }

            $text = in_array(strtolower($element->nodeName), self::CONTAINER_TAGS, true)
                ? static::looseText($element)
                : static::clean($element->textContent);

            if ($text === '') {
                continue;
            }

            $tag = strtolower($element->nodeName);
            $this->blocks[] = ['tag' => $tag, 'text' => $text];

            if ($tag === 'h1') {
                $this->h1[] = $text;
                $this->heroTexts = $this->textsIn($element->parentNode);
            } elseif (in_array($tag, ['h2', 'h3'], true) && ! $this->isInside($element, 'aside')) {
                // Sidebar box titles ("At a Glance") are page furniture, not subheadings.
                $this->subheadings[] = $text;
            }
        }

        foreach ($xpath->query('.//img', $root) as $image) {
            /** @var DOMElement $image */
            // alt="" (or aria-hidden / role="presentation") marks a decorative image, which
            // correctly has no description (WCAG); only images missing alt are a problem.
            $decorative = ($image->hasAttribute('alt') && trim($image->getAttribute('alt')) === '')
                || $image->getAttribute('aria-hidden') === 'true'
                || $image->getAttribute('role') === 'presentation';

            if ($decorative) {
                continue;
            }

            $this->images[] = [
                'src' => $image->getAttribute('src'),
                'alt' => $image->hasAttribute('alt') ? trim($image->getAttribute('alt')) : null,
            ];
        }

        $this->readLinks($xpath, $root);
    }

    protected function readLinks(DOMXPath $xpath, DOMNode $root, bool $includeSelf = false): void
    {
        $host = parse_url($this->url, PHP_URL_HOST);
        $page = strtok($this->url, '#');

        foreach ($xpath->query(($includeSelf ? 'self::a[@href] | ' : '').'.//a[@href]', $root) as $link) {
            /** @var DOMElement $link */
            $href = trim($link->getAttribute('href'));

            if ($href === '' || str_starts_with($href, '#') || preg_match('/^(mailto|tel|javascript|whatsapp|sms):/i', $href) || strtok($href, '#') === $page) {
                continue;
            }

            $linkHost = parse_url($href, PHP_URL_HOST);

            $this->links[] = [
                'href' => $href,
                'internal' => $linkHost === null || $linkHost === $host,
                'nofollow' => str_contains(strtolower($link->getAttribute('rel')), 'nofollow'),
            ];
        }
    }

    /**
     * A block inside another block (a paragraph in a list item) is read as part of it.
     */
    protected function isInsideBlock(DOMNode $element, DOMNode $root): bool
    {
        for ($parent = $element->parentNode; $parent && ! $parent->isSameNode($root); $parent = $parent->parentNode) {
            if (in_array(strtolower($parent->nodeName), self::BLOCK_TAGS, true)) {
                return true;
            }
        }

        return false;
    }

    protected function isInside(DOMNode $element, string $tag): bool
    {
        for ($parent = $element->parentNode; $parent; $parent = $parent->parentNode) {
            if (strtolower($parent->nodeName) === $tag) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    protected function textsIn(?DOMNode $container): array
    {
        if (! $container) {
            return [];
        }

        $texts = [];

        foreach ($container->getElementsByTagName('p') as $paragraph) {
            $texts[] = static::clean($paragraph->textContent);
        }

        return $texts;
    }

    /**
     * Text written directly in a container, ignoring its child elements; only real text
     * (three words or more) counts, not stray labels.
     */
    protected static function looseText(DOMElement $element): string
    {
        $text = '';

        foreach ($element->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text .= ' '.$child->textContent;
            }
        }

        $text = static::clean($text);

        return Text::wordCount($text) >= 3 ? $text : '';
    }

    /**
     * Written sentences, as opposed to labels, facts and menu items ("Duration", "5 Days",
     * "Arusha"): blocks of five words or more that end like a sentence. Readability is
     * measured on these, as Yoast measures the written text rather than the page furniture.
     *
     * @return array<int, string>
     */
    public function proseBlocks(): array
    {
        return array_values(array_filter(
            $this->textBlocks(),
            fn (string $text) => Text::wordCount($text) >= 5 && preg_match('/[.!?…]["”»’)]*$/u', $text),
        ));
    }

    /**
     * The introduction: the first written paragraph of the content, after the page header
     * (the subtitle beside the H1 is a standfirst, as Yoast reads the body text).
     */
    public function introduction(): string
    {
        foreach ($this->blocks as $block) {
            if (in_array($block['tag'], ['p', 'div'], true) && ! in_array($block['text'], $this->heroTexts, true) && in_array($block['text'], $this->proseBlocks(), true)) {
                return $block['text'];
            }
        }

        return $this->paragraphs()[0] ?? '';
    }

    /**
     * Text blocks only (no headings).
     *
     * @return array<int, string>
     */
    public function textBlocks(): array
    {
        return array_values(array_map(
            fn (array $block) => $block['text'],
            array_filter($this->blocks, fn (array $block) => ! preg_match('/^h[1-6]$/', $block['tag'])),
        ));
    }

    /**
     * @return array<int, string>
     */
    public function paragraphs(): array
    {
        return array_values(array_map(
            fn (array $block) => $block['text'],
            array_filter($this->blocks, fn (array $block) => $block['tag'] === 'p'),
        ));
    }

    /**
     * All the content's text, headings included.
     */
    public function text(): string
    {
        return implode("\n", array_column($this->blocks, 'text'));
    }

    protected static function attribute(DOMXPath $xpath, string $query, string $attribute): ?string
    {
        $node = $xpath->query($query)->item(0);

        return $node instanceof DOMElement ? static::clean($node->getAttribute($attribute)) : null;
    }

    protected static function clean(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}

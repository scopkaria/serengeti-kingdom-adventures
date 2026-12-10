<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasStandardMediaConversions;
use App\Support\CampaignSender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

class BlogPost extends Model implements HasMedia
{
    use HasSeo, HasSlug, HasStandardMediaConversions, HasTranslations, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    /**
     * Fields stored per language (en, fr, de, es).
     *
     * @var array<int, string>
     */
    public array $translatable = ['title', 'excerpt', 'body', 'meta_title', 'meta_description', 'focus_keyphrase'];

    protected $fillable = [
        'title', 'slug', 'excerpt', 'body', 'author_name', 'published_at', 'topic', 'tags',
        'is_published', 'legacy_wp_id',
        'meta_title', 'meta_description', 'focus_keyphrase', 'og_image', 'canonical_url', 'noindex',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'tags' => 'array',
        'is_published' => 'boolean',
        'noindex' => 'boolean',
    ];

    /**
     * Subscribers are emailed when a post is first published (scheduled posts are picked up
     * by the newsletter:announce-posts command once their date arrives).
     */
    protected static function booted(): void
    {
        static::saved(fn (BlogPost $post) => rescue(fn () => app(CampaignSender::class)->announce($post)));
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured_image')->singleFile();
        $this->addMediaCollection('og_image')->singleFile();
    }

    /**
     * The short introduction shown on cards and under the article title. Imported excerpts
     * often start with the title or a heading such as "Introduction"; in that case (or when
     * there is no excerpt) the first real paragraph of the story is used instead.
     */
    public function standfirst(int $limit = 240): ?string
    {
        $excerpt = trim(preg_replace('/\s+/', ' ', (string) $this->excerpt));
        $title = Str::lower(trim($this->title));
        preg_match_all('/<h[1-4][^>]*>(.*?)<\/h[1-4]>/is', (string) $this->body, $headings);
        preg_match('/<title[^>]*>(.*?)<\/title>/is', (string) $this->body, $pageTitle);
        $openingHeadings = array_map(
            fn (string $heading) => Str::lower(trim(html_entity_decode(strip_tags($heading)))),
            [...array_slice($headings[1], 0, 2), $pageTitle[1] ?? ''],
        );

        $startsBadly = $excerpt === ''
            || Str::startsWith(Str::lower($excerpt), array_filter([$title, 'introduction', 'overview', Str::lower(Str::before($this->title, ':')), ...$openingHeadings]));

        if (! $startsBadly) {
            return Str::limit($excerpt, $limit);
        }

        preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $this->article()['html'], $paragraphs);

        foreach ($paragraphs[1] as $paragraph) {
            // Some imported posts open a paragraph with a bold heading and a line break.
            $paragraph = preg_replace('/^\s*<(strong|b)\b[^>]*>.*?<\/\1>\s*(<br\s*\/?>)?/is', '', $paragraph);
            $text = trim(html_entity_decode(strip_tags($paragraph)));

            if (str_word_count($text) >= 12) {
                return Str::limit($text, $limit);
            }
        }

        return $excerpt !== '' ? Str::limit($excerpt, $limit) : null;
    }

    /**
     * Journal topics, used for the filter on the blog page and the label on each story.
     *
     * @return array<string, string>
     */
    public static function topics(): array
    {
        return [
            'safari-planning' => __('Safari Planning'),
            'great-migration' => __('Great Migration'),
            'kilimanjaro' => __('Kilimanjaro & Mountains'),
            'chimpanzees' => __('Chimpanzees & Primates'),
            'culture' => __('Culture & People'),
            'zanzibar' => __('Zanzibar & Beaches'),
            'responsible-travel' => __('Responsible Travel'),
        ];
    }

    public function topicLabel(): ?string
    {
        return static::topics()[$this->topic] ?? null;
    }

    /** "quick" (under 5 min), "medium" (5–10) or "long" (10+), for the reading-time filter. */
    public function lengthBand(): string
    {
        return match (true) {
            $this->readingMinutes() < 5 => 'quick',
            $this->readingMinutes() <= 10 => 'medium',
            default => 'long',
        };
    }

    /** About 220 words a minute, never less than one. */
    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 220));
    }

    /**
     * The body prepared for the article page: every section heading (h2) gets an anchor
     * for the contents list, a first heading that only repeats the title is dropped, and
     * leftover editor attributes (data-start, data-end, ...) are removed.
     *
     * @return array{html: string, headings: array<int, array{id: string, title: string}>}
     */
    public function article(): array
    {
        $body = trim((string) $this->body);

        if ($body === '') {
            return ['html' => '', 'headings' => []];
        }

        $document = new \DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div id="article-root">'.$body.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $document->getElementById('article-root');
        $xpath = new \DOMXPath($document);

        // Old WordPress imports sometimes contain a whole pasted web page: drop the page
        // furniture and keep only what was inside its <body>.
        foreach ($xpath->query('.//script | .//style | .//meta | .//link | .//title | .//head | .//noscript | .//comment()', $root) as $junk) {
            $junk->parentNode?->removeChild($junk);
        }

        foreach ($xpath->query('.//*[@style]', $root) as $styled) {
            $styled->removeAttribute('style');
        }

        foreach ($xpath->query('.//html | .//body | .//header | .//footer | .//main | .//article | .//section | .//div', $root) as $wrapper) {
            while ($wrapper->firstChild) {
                $wrapper->parentNode->insertBefore($wrapper->firstChild, $wrapper);
            }
            $wrapper->parentNode->removeChild($wrapper);
        }

        $this->wrapLooseText($document, $root);

        foreach ($xpath->query('.//*[@*[starts-with(name(), "data-")]]', $root) as $element) {
            foreach (iterator_to_array($element->attributes) as $attribute) {
                if (str_starts_with($attribute->name, 'data-')) {
                    $element->removeAttribute($attribute->name);
                }
            }
        }

        $first = null;
        foreach ($root->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                $first = $node;
                break;
            }
        }

        if ($first?->tagName === 'h2') {
            similar_text(Str::lower(trim($first->textContent)), Str::lower(trim($this->title)), $percent);

            if ($percent >= 70) {
                $root->removeChild($first);
            }
        }

        $headings = [];
        $used = [];

        foreach ($xpath->query('.//h2', $root) as $heading) {
            $title = trim(preg_replace('/\s+/', ' ', $heading->textContent));
            $id = Str::slug($title) ?: 'section';
            $id = isset($used[$id]) ? $id.'-'.(++$used[$id]) : $id;
            $used[$id] ??= 1;
            $heading->setAttribute('id', $id);
            $headings[] = ['id' => $id, 'title' => $title];
        }

        $html = '';
        foreach ($root->childNodes as $node) {
            $html .= $document->saveHTML($node);
        }

        return ['html' => $html, 'headings' => $headings];
    }

    /**
     * Text written straight into the body (not inside a paragraph) is wrapped in <p>
     * tags, together with any inline formatting around it, so it gets article styling.
     */
    protected function wrapLooseText(\DOMDocument $document, \DOMElement $root): void
    {
        $inline = ['a', 'strong', 'b', 'em', 'i', 'span', 'br', 'u', 'small', 'sup', 'sub', 'mark'];
        $run = [];

        $flush = function () use (&$run, $document, $root): void {
            $text = trim(implode('', array_map(fn (\DOMNode $node) => $node->textContent, $run)));

            if ($text !== '') {
                $paragraph = $document->createElement('p');
                $root->insertBefore($paragraph, $run[0]);

                foreach ($run as $node) {
                    $paragraph->appendChild($node);
                }
            } else {
                foreach ($run as $node) {
                    $node->parentNode?->removeChild($node);
                }
            }

            $run = [];
        };

        foreach (iterator_to_array($root->childNodes) as $node) {
            $isInline = $node instanceof \DOMText || ($node instanceof \DOMElement && in_array(strtolower($node->tagName), $inline, true));

            $isInline ? $run[] = $node : ($run !== [] && $flush());
        }

        if ($run !== []) {
            $flush();
        }
    }

    /**
     * Questions in the story, for the FAQ rich result: every h3 that ends with a question
     * mark, answered by the text that follows it up to the next heading.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    public function faqs(): array
    {
        $html = $this->article()['html'];

        if (! str_contains($html, '<h3')) {
            return [];
        }

        $document = new \DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $faqs = [];

        foreach ($document->getElementsByTagName('h3') as $heading) {
            $question = trim(preg_replace('/\s+/', ' ', $heading->textContent));

            if (! str_ends_with($question, '?')) {
                continue;
            }

            $answer = [];

            for ($node = $heading->nextSibling; $node && ! preg_match('/^h[1-6]$/i', $node->nodeName); $node = $node->nextSibling) {
                $answer[] = trim(preg_replace('/\s+/', ' ', $node->textContent));
            }

            if ($answer = trim(implode(' ', array_filter($answer)))) {
                $faqs[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $faqs;
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->excerpt;
    }

    protected function seoFallbackUrl(): string
    {
        return route('blog.show', $this->slug);
    }
}

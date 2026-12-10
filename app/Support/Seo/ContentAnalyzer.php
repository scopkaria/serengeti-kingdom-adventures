<?php

namespace App\Support\Seo;

use App\Models\SeoReport;

/**
 * The SEO and readability checks run on a rendered page, modelled on Yoast SEO's
 * assessments. Every check is good, ok or bad; a score is the share of the maximum
 * (good = 9, ok = 6, bad = 3 points per check), as Yoast computes it.
 */
class ContentAnalyzer
{
    protected const POINTS = [SeoReport::GOOD => 9, SeoReport::OK => 6, SeoReport::BAD => 3];

    /**
     * Readability needs enough text to mean anything.
     */
    public const MIN_WORDS_FOR_READABILITY = 50;

    /**
     * How many checks need a keyphrase.
     */
    protected const KEYPHRASE_CHECKS = 9;

    /**
     * @param  array<int, string>  $otherPagesWithKeyphrase  labels of other pages using the same keyphrase
     * @return array<int, array{id: string, label: string, status: string, text: string}>
     */
    public function seoChecks(PageSnapshot $page, ?string $keyphrase, string $locale, bool $checkSlug = true, array $otherPagesWithKeyphrase = []): array
    {
        $language = Language::for($locale);
        $text = $page->text();
        $wordCount = Text::wordCount($text);
        $checks = [];

        if (blank($keyphrase)) {
            // Counts as failing every keyphrase check it stands in for, so a page without a
            // keyphrase can never look better than one that has been optimised.
            $checks[] = $this->check('keyphrase', 'Focus keyphrase', SeoReport::BAD, 'No focus keyphrase is set for this language. Set the search phrase this page should rank for to get the full analysis.') + ['weight' => self::KEYPHRASE_CHECKS];
        } else {
            $checks = array_merge($checks, $this->keyphraseChecks($page, $keyphrase, $language, $wordCount, $checkSlug, $otherPagesWithKeyphrase));
        }

        $checks[] = $this->titleWidthCheck($page->title);
        $checks[] = $this->metaDescriptionCheck($page->metaDescription);
        $checks[] = $this->textLengthCheck($wordCount);
        $checks[] = $this->headingCheck(count($page->h1));
        $checks = array_merge($checks, $this->linkChecks($page));

        if ($page->images) {
            $checks[] = $this->imageAltCheck($page->images);
        }

        $checks[] = filled($page->ogImage)
            ? $this->check('og_image', 'Share image', SeoReport::GOOD, 'The page has a share image for Facebook, WhatsApp, LinkedIn and X.')
            : $this->check('og_image', 'Share image', SeoReport::BAD, 'The page has no share image (og:image). Links shared on social networks will show without a picture.');

        $checks[] = $this->canonicalCheck($page);

        $checks[] = str_contains(strtolower((string) $page->robots), 'noindex')
            ? $this->check('indexable', 'Search visibility', SeoReport::BAD, 'This page is hidden from search engines (noindex). It will not appear in Google.')
            : $this->check('indexable', 'Search visibility', SeoReport::GOOD, 'Search engines may show this page.');

        return $checks;
    }

    /**
     * @return array<int, array{id: string, label: string, status: string, text: string}>
     */
    public function readabilityChecks(PageSnapshot $page, string $locale): array
    {
        $language = Language::for($locale);
        $sentences = [];

        foreach ($page->proseBlocks() as $block) {
            foreach (Text::sentences($block) as $sentence) {
                $sentences[] = $sentence;
            }
        }

        $words = Text::words(implode(' ', $sentences));

        if (count($words) < self::MIN_WORDS_FOR_READABILITY || ! $sentences) {
            return [];
        }

        $sentenceWords = array_map(fn (string $sentence) => array_map('mb_strtolower', Text::words($sentence)), $sentences);
        $checks = [];

        $checks[] = $this->readingEaseCheck($words, count($sentences), $language);
        $checks[] = $this->sentenceLengthCheck($sentenceWords, $language);
        $checks[] = $this->paragraphLengthCheck($page->paragraphs());
        $checks[] = $this->subheadingDistributionCheck($page);
        $checks[] = $this->passiveVoiceCheck($sentenceWords, $language);

        if (count($words) >= 200) {
            $checks[] = $this->transitionWordsCheck($sentences, $sentenceWords, $language);
        }

        $checks[] = $this->sentenceBeginningsCheck($sentenceWords);

        return $checks;
    }

    /**
     * @param  array<int, array{status: string, weight?: int}>  $checks
     */
    public static function score(array $checks): ?int
    {
        if (! $checks) {
            return null;
        }

        $points = array_sum(array_map(fn (array $check) => self::POINTS[$check['status']] * ($check['weight'] ?? 1), $checks));
        $weights = array_sum(array_map(fn (array $check) => $check['weight'] ?? 1, $checks));

        return (int) round($points / ($weights * 9) * 100);
    }

    /**
     * @param  array<int, string>  $otherPagesWithKeyphrase
     * @return array<int, array{id: string, label: string, status: string, text: string}>
     */
    protected function keyphraseChecks(PageSnapshot $page, string $keyphrase, Language $language, int $wordCount, bool $checkSlug, array $otherPagesWithKeyphrase): array
    {
        $checks = [];
        $contentWords = Text::contentWords($keyphrase, $language);
        $keyphraseLength = count($contentWords);

        $checks[] = match (true) {
            $keyphraseLength <= 4 => $this->check('keyphrase_length', 'Keyphrase length', SeoReport::GOOD, "The keyphrase has {$keyphraseLength} meaningful ".str('word')->plural($keyphraseLength).'. Good.'),
            $keyphraseLength <= 8 => $this->check('keyphrase_length', 'Keyphrase length', SeoReport::OK, "The keyphrase has {$keyphraseLength} meaningful words. Shorter phrases (up to 4 words) are easier to rank for."),
            default => $this->check('keyphrase_length', 'Keyphrase length', SeoReport::BAD, "The keyphrase has {$keyphraseLength} meaningful words, which is too long. Keep it to 4 or fewer."),
        };

        // Title: best at the start.
        $checks[] = match (true) {
            Text::startsWithPhrase($page->title, $keyphrase) => $this->check('keyphrase_title', 'Keyphrase in SEO title', SeoReport::GOOD, 'The SEO title starts with the exact keyphrase. Good.'),
            Text::countPhrase($page->title, $keyphrase) > 0 => $this->check('keyphrase_title', 'Keyphrase in SEO title', SeoReport::OK, 'The exact keyphrase is in the SEO title, but not at the start. Move it to the beginning for the best effect.'),
            Text::containsAllWords($page->title, $contentWords) => $this->check('keyphrase_title', 'Keyphrase in SEO title', SeoReport::OK, 'All the words of the keyphrase are in the SEO title, but not as the exact phrase. Use the exact keyphrase, at the start.'),
            default => $this->check('keyphrase_title', 'Keyphrase in SEO title', SeoReport::BAD, 'The exact keyphrase is not in the SEO title. Add it, preferably at the start.'),
        };

        // Introduction: the first paragraph.
        $introduction = $page->introduction();
        $inSentence = collect(Text::sentences($introduction))->contains(fn (string $sentence) => Text::mentions($sentence, $keyphrase, $language));
        $checks[] = match (true) {
            $inSentence => $this->check('keyphrase_intro', 'Keyphrase in introduction', SeoReport::GOOD, 'The keyphrase appears in the first paragraph. Good.'),
            Text::containsAllWords($introduction, $contentWords) => $this->check('keyphrase_intro', 'Keyphrase in introduction', SeoReport::OK, 'The words of the keyphrase are in the first paragraph, but not together in one sentence.'),
            default => $this->check('keyphrase_intro', 'Keyphrase in introduction', SeoReport::BAD, 'The keyphrase does not appear in the first paragraph. Mention it early so readers and search engines see the topic straight away.'),
        };

        // Meta description: once or twice.
        $inDescription = Text::countPhrase((string) $page->metaDescription, $keyphrase) ?: (Text::containsAllWords((string) $page->metaDescription, $contentWords) ? 1 : 0);
        $checks[] = match (true) {
            blank($page->metaDescription) => $this->check('keyphrase_meta', 'Keyphrase in meta description', SeoReport::BAD, 'There is no meta description to contain the keyphrase.'),
            $inDescription === 0 => $this->check('keyphrase_meta', 'Keyphrase in meta description', SeoReport::BAD, 'The meta description does not contain the keyphrase. Add it so Google can highlight it in the results.'),
            $inDescription <= 2 => $this->check('keyphrase_meta', 'Keyphrase in meta description', SeoReport::GOOD, 'The keyphrase appears in the meta description. Good.'),
            default => $this->check('keyphrase_meta', 'Keyphrase in meta description', SeoReport::BAD, "The keyphrase appears {$inDescription} times in the meta description. Once or twice is enough."),
        };

        // Density.
        // As Yoast counts it: each sentence (or heading) that contains every word of the
        // keyphrase, in any order and with small endings, is one occurrence.
        $occurrences = 0;

        foreach ($page->blocks as $block) {
            foreach (preg_match('/^h[1-6]$/', $block['tag']) ? [$block['text']] : Text::sentences($block['text']) as $sentence) {
                $occurrences += Text::containsAllWords($sentence, $contentWords) ? 1 : 0;
            }
        }

        $density = $wordCount ? $occurrences / $wordCount * 100 : 0;
        $minimum = max(1, (int) round($wordCount * 0.005));
        $maximum = max(2, (int) floor($wordCount * 0.03));
        $found = "The keyphrase was found {$occurrences} ".str('time')->plural($occurrences).' ('.number_format($density, 1).'%).';
        $checks[] = match (true) {
            $occurrences === 0 => $this->check('keyphrase_density', 'Keyphrase density', SeoReport::BAD, "The keyphrase was not found in the text. Use it at least {$minimum} ".str('time')->plural($minimum).' for a text of this length.'),
            $occurrences < $minimum => $this->check('keyphrase_density', 'Keyphrase density', SeoReport::OK, "{$found} Aim for at least {$minimum} for a text of this length."),
            $occurrences <= $maximum => $this->check('keyphrase_density', 'Keyphrase density', SeoReport::GOOD, "{$found} Good."),
            default => $this->check('keyphrase_density', 'Keyphrase density', SeoReport::BAD, "{$found} That is more than the recommended maximum of {$maximum}; it reads as keyword stuffing."),
        };

        // Subheadings.
        if ($page->subheadings) {
            // As Yoast: a subheading reflects the topic when it holds more than half of the
            // keyphrase's words.
            $withKeyphrase = count(array_filter($page->subheadings, fn (string $heading) => Text::shareOfWords($heading, $contentWords) > 0.5));
            $share = $withKeyphrase / count($page->subheadings) * 100;
            $summary = "{$withKeyphrase} of ".count($page->subheadings).' H2/H3 subheadings mention the keyphrase.';
            $checks[] = match (true) {
                $withKeyphrase === 0 => $this->check('keyphrase_subheadings', 'Keyphrase in subheadings', SeoReport::BAD, 'No H2 or H3 subheading mentions the keyphrase. Use it (or its words) in some of them.'),
                count($page->subheadings) === 1 || ($share >= 30 && $share <= 75) => $this->check('keyphrase_subheadings', 'Keyphrase in subheadings', SeoReport::GOOD, "{$summary} Good."),
                $share < 30 => $this->check('keyphrase_subheadings', 'Keyphrase in subheadings', SeoReport::OK, "{$summary} Use it in a few more (about a third of them)."),
                default => $this->check('keyphrase_subheadings', 'Keyphrase in subheadings', SeoReport::OK, "{$summary} That is a lot; vary the wording so it does not read as over-optimised."),
            };
        }

        // URL.
        if ($checkSlug) {
            $slug = str_replace('-', ' ', basename((string) parse_url($page->url, PHP_URL_PATH)));
            $slugWords = explode(' ', Text::normalize($slug));
            $present = count(array_filter($contentWords, fn (string $word) => (bool) array_filter($slugWords, fn (string $slugWord) => str_starts_with($slugWord, $word) || str_starts_with($word, $slugWord) && strlen($slugWord) > 3)));
            $checks[] = match (true) {
                $present === count($contentWords) => $this->check('keyphrase_slug', 'Keyphrase in URL', SeoReport::GOOD, 'The page address (slug) contains the keyphrase. Good.'),
                $present > 0 => $this->check('keyphrase_slug', 'Keyphrase in URL', SeoReport::OK, 'The page address contains part of the keyphrase.'),
                default => $this->check('keyphrase_slug', 'Keyphrase in URL', SeoReport::BAD, 'The page address (slug) does not contain the keyphrase.'),
            };
        }

        // Images.
        $checks[] = match (true) {
            ! $page->images => $this->check('keyphrase_images', 'Keyphrase in image alt text', SeoReport::BAD, 'This page has no images. Add a relevant photo with the keyphrase in its alt text.'),
            collect($page->images)->contains(fn (array $image) => Text::mentions((string) $image['alt'], $keyphrase, $language)) => $this->check('keyphrase_images', 'Keyphrase in image alt text', SeoReport::GOOD, 'At least one image has the keyphrase in its alt text. Good.'),
            default => $this->check('keyphrase_images', 'Keyphrase in image alt text', SeoReport::OK, 'No image alt text mentions the keyphrase. Describe at least one photo using it.'),
        };

        $checks[] = $otherPagesWithKeyphrase
            ? $this->check('keyphrase_unique', 'Previously used keyphrase', SeoReport::BAD, 'This keyphrase is also the focus of: '.implode(', ', array_slice($otherPagesWithKeyphrase, 0, 3)).(count($otherPagesWithKeyphrase) > 3 ? ' and more' : '').'. Pages competing for the same phrase weaken each other; give each its own.')
            : $this->check('keyphrase_unique', 'Previously used keyphrase', SeoReport::GOOD, 'No other page targets this keyphrase. Good.');

        return $checks;
    }

    protected function titleWidthCheck(string $title): array
    {
        $width = (int) round(Text::titleWidth($title));
        $length = mb_strlen($title);

        return match (true) {
            $title === '' => $this->check('title_width', 'SEO title width', SeoReport::BAD, 'The page has no title.'),
            $width > 650 => $this->check('title_width', 'SEO title width', SeoReport::BAD, "The title is {$length} characters ({$width}px); Google cuts titles off at about 600px. Shorten it."),
            $width > 600 => $this->check('title_width', 'SEO title width', SeoReport::OK, "The title is {$length} characters ({$width}px), slightly over the 600px Google shows. The end may be cut off."),
            $width < 300 => $this->check('title_width', 'SEO title width', SeoReport::OK, "The title is short ({$length} characters, {$width}px). Use the space to describe the page better."),
            default => $this->check('title_width', 'SEO title width', SeoReport::GOOD, "The title is {$length} characters ({$width}px of about 600px). Good."),
        };
    }

    protected function metaDescriptionCheck(?string $description): array
    {
        $length = mb_strlen((string) $description);

        return match (true) {
            $length === 0 => $this->check('meta_length', 'Meta description length', SeoReport::BAD, 'There is no meta description. Google will pick text from the page instead.'),
            $length < 120 => $this->check('meta_length', 'Meta description length', SeoReport::OK, "The meta description is {$length} characters. Up to 156 are shown, so use the space."),
            $length <= 156 => $this->check('meta_length', 'Meta description length', SeoReport::GOOD, "The meta description is {$length} characters. Good."),
            default => $this->check('meta_length', 'Meta description length', SeoReport::OK, "The meta description is {$length} characters; Google shows about 156, so the end may be cut off."),
        };
    }

    protected function textLengthCheck(int $wordCount): array
    {
        return match (true) {
            $wordCount >= 300 => $this->check('text_length', 'Text length', SeoReport::GOOD, "The page has {$wordCount} words. Good."),
            $wordCount >= 200 => $this->check('text_length', 'Text length', SeoReport::OK, "The page has {$wordCount} words. At least 300 is recommended."),
            default => $this->check('text_length', 'Text length', SeoReport::BAD, "The page has only {$wordCount} words, well below the recommended 300."),
        };
    }

    protected function headingCheck(int $h1Count): array
    {
        return match (true) {
            $h1Count === 1 => $this->check('h1', 'Main heading (H1)', SeoReport::GOOD, 'The page has exactly one H1 heading. Good.'),
            $h1Count === 0 => $this->check('h1', 'Main heading (H1)', SeoReport::BAD, 'The page has no H1 heading.'),
            default => $this->check('h1', 'Main heading (H1)', SeoReport::OK, "The page has {$h1Count} H1 headings. Use one main heading."),
        };
    }

    /**
     * @return array<int, array{id: string, label: string, status: string, text: string}>
     */
    protected function linkChecks(PageSnapshot $page): array
    {
        $internal = array_filter($page->links, fn (array $link) => $link['internal']);
        $followedInternal = array_filter($internal, fn (array $link) => ! $link['nofollow']);
        $outbound = array_filter($page->links, fn (array $link) => ! $link['internal']);

        return [
            match (true) {
                count($followedInternal) > 0 => $this->check('internal_links', 'Internal links', SeoReport::GOOD, 'The text links to '.count($followedInternal).' other '.str('page')->plural(count($followedInternal)).' on the site. Good.'),
                count($internal) > 0 => $this->check('internal_links', 'Internal links', SeoReport::OK, 'The only internal links are nofollow. Add normal links to related pages.'),
                default => $this->check('internal_links', 'Internal links', SeoReport::BAD, 'The text has no links to other pages on the site. Link to related tours, destinations or guides.'),
            },
            count($outbound) > 0
                ? $this->check('outbound_links', 'Outbound links', SeoReport::GOOD, 'The page links to '.count($outbound).' external '.str('source')->plural(count($outbound)).'. Good.')
                : $this->check('outbound_links', 'Outbound links', SeoReport::OK, 'The page has no links to other websites. Linking to an authoritative source (a park authority, an airline) can help.'),
        ];
    }

    /**
     * @param  array<int, array{src: string, alt: string|null}>  $images
     */
    protected function imageAltCheck(array $images): array
    {
        $missing = count(array_filter($images, fn (array $image) => blank($image['alt'])));
        $total = count($images);

        return match (true) {
            $missing === 0 => $this->check('image_alt', 'Image alt text', SeoReport::GOOD, ($total === 1 ? 'The image has' : "All {$total} images have").' alt text. Good.'),
            $missing <= $total / 2 => $this->check('image_alt', 'Image alt text', SeoReport::OK, "{$missing} of {$total} images have no alt text. Describe them for search engines and screen readers."),
            default => $this->check('image_alt', 'Image alt text', SeoReport::BAD, "{$missing} of {$total} images have no alt text."),
        };
    }

    protected function canonicalCheck(PageSnapshot $page): array
    {
        $canonical = (string) $page->canonical;

        return match (true) {
            $canonical === '' => $this->check('canonical', 'Canonical URL', SeoReport::BAD, 'The page has no canonical URL, so duplicate addresses may compete with it.'),
            rtrim(strtok($canonical, '?'), '/') !== rtrim(strtok($page->url, '?'), '/') => $this->check('canonical', 'Canonical URL', SeoReport::OK, "The page tells search engines to index another address instead: {$canonical}"),
            default => $this->check('canonical', 'Canonical URL', SeoReport::GOOD, 'The page has a canonical URL pointing to itself. Good.'),
        };
    }

    /**
     * @param  array<int, string>  $words
     */
    protected function readingEaseCheck(array $words, int $sentenceCount, Language $language): array
    {
        $syllables = array_sum(array_map(fn (string $word) => $language->syllables($word), $words));
        $score = round($language->readingEase(count($words) / $sentenceCount, $syllables / count($words)), 1);

        return match (true) {
            $score >= 60 => $this->check('reading_ease', 'Flesch reading ease', SeoReport::GOOD, "The text scores {$score}, which is easy to read. Good."),
            $score >= 50 => $this->check('reading_ease', 'Flesch reading ease', SeoReport::OK, "The text scores {$score}, which is fairly difficult. Shorter sentences and simpler words would help."),
            default => $this->check('reading_ease', 'Flesch reading ease', SeoReport::BAD, "The text scores {$score}, which is difficult to read. Use shorter sentences and simpler words."),
        };
    }

    /**
     * @param  array<int, array<int, string>>  $sentenceWords
     */
    protected function sentenceLengthCheck(array $sentenceWords, Language $language): array
    {
        $limit = $language->sentenceLengthLimit();
        $long = count(array_filter($sentenceWords, fn (array $words) => count($words) > $limit));
        $share = round($long / count($sentenceWords) * 100, 1);

        return match (true) {
            $share <= 25 => $this->check('sentence_length', 'Sentence length', SeoReport::GOOD, "{$share}% of sentences have more than {$limit} words (25% at most is recommended). Good."),
            $share <= 30 => $this->check('sentence_length', 'Sentence length', SeoReport::OK, "{$share}% of sentences have more than {$limit} words, slightly above the recommended 25%."),
            default => $this->check('sentence_length', 'Sentence length', SeoReport::BAD, "{$share}% of sentences have more than {$limit} words; 25% at most is recommended. Split the longest ones."),
        };
    }

    /**
     * @param  array<int, string>  $paragraphs
     */
    protected function paragraphLengthCheck(array $paragraphs): array
    {
        $longest = $paragraphs ? max(array_map(fn (string $paragraph) => Text::wordCount($paragraph), $paragraphs)) : 0;

        return match (true) {
            $longest <= 150 => $this->check('paragraph_length', 'Paragraph length', SeoReport::GOOD, 'No paragraph is too long. Good.'),
            $longest <= 200 => $this->check('paragraph_length', 'Paragraph length', SeoReport::OK, "The longest paragraph has {$longest} words; keep paragraphs under 150."),
            default => $this->check('paragraph_length', 'Paragraph length', SeoReport::BAD, "A paragraph has {$longest} words; keep paragraphs under 150 words."),
        };
    }

    protected function subheadingDistributionCheck(PageSnapshot $page): array
    {
        $sections = [0];
        $hasSubheadings = false;

        foreach ($page->blocks as $block) {
            if (preg_match('/^h[2-6]$/', $block['tag'])) {
                $hasSubheadings = true;
                $sections[] = 0;
            } elseif ($block['tag'] !== 'h1') {
                $sections[array_key_last($sections)] += Text::wordCount($block['text']);
            }
        }

        $total = array_sum($sections);
        $longest = max($sections);

        return match (true) {
            ! $hasSubheadings && $total <= 300 => $this->check('subheadings', 'Subheading distribution', SeoReport::GOOD, 'The text is short enough not to need subheadings.'),
            ! $hasSubheadings => $this->check('subheadings', 'Subheading distribution', SeoReport::BAD, "The text has {$total} words and no subheadings. Break it up with H2/H3 headings."),
            $longest <= 300 => $this->check('subheadings', 'Subheading distribution', SeoReport::GOOD, 'Subheadings are spread well through the text. Good.'),
            $longest <= 350 => $this->check('subheadings', 'Subheading distribution', SeoReport::OK, "One section has {$longest} words without a subheading; aim for 300 at most."),
            default => $this->check('subheadings', 'Subheading distribution', SeoReport::BAD, "One section has {$longest} words without a subheading. Add a heading every 300 words or so."),
        };
    }

    /**
     * @param  array<int, array<int, string>>  $sentenceWords
     */
    protected function passiveVoiceCheck(array $sentenceWords, Language $language): array
    {
        $passive = count(array_filter($sentenceWords, fn (array $words) => $language->isPassive($words)));
        $share = round($passive / count($sentenceWords) * 100, 1);

        return match (true) {
            $share <= 10 => $this->check('passive_voice', 'Passive voice', SeoReport::GOOD, "{$share}% of sentences are in the passive voice (10% at most is recommended). Good."),
            $share <= 15 => $this->check('passive_voice', 'Passive voice', SeoReport::OK, "{$share}% of sentences are in the passive voice, a little above the recommended 10%."),
            default => $this->check('passive_voice', 'Passive voice', SeoReport::BAD, "{$share}% of sentences are in the passive voice; 10% at most is recommended. Prefer active sentences."),
        };
    }

    /**
     * @param  array<int, string>  $sentences
     * @param  array<int, array<int, string>>  $sentenceWords
     */
    protected function transitionWordsCheck(array $sentences, array $sentenceWords, Language $language): array
    {
        $with = 0;

        foreach ($sentences as $index => $sentence) {
            $lower = mb_strtolower(str_replace(['’', '‘'], "'", $sentence));
            $plain = trim(preg_replace('/[^\p{L}\p{N}\'\- ]+/u', ' ', $lower));

            if ($language->hasTransitionWord(preg_replace('/\s+/', ' ', $plain), $sentenceWords[$index])) {
                $with++;
            }
        }

        $share = round($with / count($sentences) * 100, 1);

        return match (true) {
            $share >= 30 => $this->check('transition_words', 'Transition words', SeoReport::GOOD, "{$share}% of sentences contain a transition word. Good."),
            $share >= 20 => $this->check('transition_words', 'Transition words', SeoReport::OK, "{$share}% of sentences contain a transition word; 30% or more reads more smoothly."),
            default => $this->check('transition_words', 'Transition words', SeoReport::BAD, "Only {$share}% of sentences contain a transition word (such as 'however', 'for example'). Aim for 30%."),
        };
    }

    /**
     * @param  array<int, array<int, string>>  $sentenceWords
     */
    protected function sentenceBeginningsCheck(array $sentenceWords): array
    {
        $longestRun = 0;
        $run = 0;
        $previous = null;
        $repeatedWord = null;

        foreach ($sentenceWords as $words) {
            $first = $words[0] ?? null;
            $run = $first !== null && $first === $previous ? $run + 1 : 1;
            $previous = $first;

            if ($run > $longestRun) {
                $longestRun = $run;
                $repeatedWord = $first;
            }
        }

        return $longestRun >= 3
            ? $this->check('sentence_beginnings', 'Consecutive sentences', SeoReport::BAD, "{$longestRun} sentences in a row start with \"{$repeatedWord}\". Vary how sentences begin.")
            : $this->check('sentence_beginnings', 'Consecutive sentences', SeoReport::GOOD, 'Sentences begin in varied ways. Good.');
    }

    /**
     * @return array{id: string, label: string, status: string, text: string}
     */
    protected function check(string $id, string $label, string $status, string $text): array
    {
        return compact('id', 'label', 'status', 'text');
    }
}

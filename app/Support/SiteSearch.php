<?php

namespace App\Support;

use App\Models\Accommodation;
use App\Models\AddOn;
use App\Models\BikeRide;
use App\Models\BlogPost;
use App\Models\Culture;
use App\Models\Destination;
use App\Models\Mountain;
use App\Models\MountainRoute;
use App\Models\Page;
use App\Models\Tour;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Searches the public website: trips, destinations, lodges, mountains and routes, bike
 * rides, add-ons, cultures, blog stories and pages, in the visitor's language (and in
 * English, which every page has). Only published content is found.
 *
 * Titles and everything a visitor can read on the page are searched. The text is compared
 * in PHP rather than with SQL LIKE so that HTML tags and JSON keys never match, and so that
 * capitals and accents are ignored the same way on every database.
 */
class SiteSearch
{
    public const MIN_LENGTH = 3;

    /**
     * Pages whose words live in a Blade view are read at most this often, per language.
     */
    protected const RENDERED_TEXT_TTL_SECONDS = 3600;

    protected const RANK_TITLE_START = 0;

    protected const RANK_TITLE_CONTAINS = 1;

    protected const RANK_TITLE_WORDS = 2;

    protected const RANK_TEXT_WHOLE_PHRASE = 3;

    protected const RANK_TEXT_PHRASE = 4;

    protected const RANK_TEXT_WORDS = 5;

    /**
     * Differences ignored when comparing text. Each character maps to exactly one other, so
     * a position in the compared text is also the position in the original.
     *
     * @var array<string, string>
     */
    protected const FOLDED_CHARACTERS = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
        'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y',
        '’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-',
    ];

    /**
     * @return Collection<int, array{type: string, title: string, url: string, image: ?string, meta: ?string, snippet: ?array{before: string, match: string, after: string}}>
     */
    public function search(string $query, int $perType = 5): Collection
    {
        $query = trim(preg_replace('/\s+/', ' ', $query));

        if (mb_strlen($query) < self::MIN_LENGTH) {
            return collect();
        }

        $needle = $this->fold($query);

        $results = collect()
            ->merge($this->destinations($needle, $perType))
            ->merge($this->mountains($needle, $perType))
            ->merge($this->tours($needle, $perType))
            ->merge($this->routes($needle, $perType))
            ->merge($this->bikeRides($needle, $perType))
            ->merge($this->cultures($needle, $perType))
            ->merge($this->addOns($needle, $perType))
            ->merge($this->lodges($needle, $perType))
            ->merge($this->posts($needle, $perType))
            ->merge($this->pages($needle, $perType))
            ->merge($this->staticPages($needle));

        // Matches in titles come first, then the pages that mention the words most.
        return $results
            ->values()
            ->sortBy(fn (array $result, int $index) => [$result['rank'], -$result['hits'], $index])
            ->map(fn (array $result) => Arr::except($result, ['rank', 'hits']))
            ->values();
    }

    /**
     * Finds the records that match, best first, and turns them into results.
     *
     * @param  Builder<covariant Model>  $query
     * @param  array<int, string>  $fields  The fields a visitor can read on the record's page.
     * @param  Closure(mixed): array{type: string, title: string, url: string, image: ?string, meta: ?string}  $toResult
     * @param  (Closure(mixed): string)|null  $extraText  Words on the page that are not in those fields.
     * @return Collection<int, array<string, mixed>>
     */
    protected function find(Builder $query, string $needle, string $titleField, array $fields, int $limit, Closure $toResult, ?Closure $extraText = null): Collection
    {
        $records = $query->get();

        $matches = $records
            ->map(function (Model $model) use ($needle, $titleField, $fields, $extraText): ?array {
                $match = $this->match(
                    $needle,
                    $this->translations($model, $titleField),
                    fn (): array => $this->readableText($model, $fields, $extraText ? $extraText($model) : ''),
                );

                return $match ? [...$match, 'model' => $model] : null;
            })
            ->filter()
            ->toBase()
            ->sortBy(fn (array $match, int $index) => [$match['rank'], -$match['hits'], $index])
            ->take($limit);

        EloquentCollection::make($matches->pluck('model')->all())->load('media');

        return $matches
            ->map(fn (array $match) => $this->result($toResult($match['model']), $match))
            ->values();
    }

    /**
     * How well a page matches, or null when it does not. The text is only read when the
     * title alone does not settle it.
     *
     * @param  array<int, string>  $titles
     * @param  Closure(): array<int, string>  $texts
     * @return array{rank: int, hits: int, snippet: ?array{before: string, match: string, after: string}, fragment: ?string}|null
     */
    protected function match(string $needle, array $titles, Closure $texts): ?array
    {
        $words = explode(' ', $needle);

        $titleRank = collect($titles)
            ->map(fn (string $title) => $this->fold($title))
            ->map(fn (string $title) => match (true) {
                str_starts_with($title, $needle) => self::RANK_TITLE_START,
                str_contains($title, $needle) => self::RANK_TITLE_CONTAINS,
                $this->containsAll($title, $words) => self::RANK_TITLE_WORDS,
                default => null,
            })
            ->filter(fn (?int $rank) => $rank !== null)
            ->min();

        if ($titleRank !== null) {
            return ['rank' => $titleRank, 'hits' => 0, 'snippet' => null, 'fragment' => null];
        }

        foreach ($texts() as $text) {
            $folded = $this->fold($text);

            if (! $this->containsAll($folded, $words)) {
                continue;
            }

            $phrasePosition = mb_strpos($folded, $needle);
            $isWholePhrase = preg_match('/(?<![\p{L}\p{N}])'.preg_quote($needle, '/').'(?![\p{L}\p{N}])/u', $folded) === 1;
            $found = $phrasePosition === false ? $words[0] : $needle;
            $position = $phrasePosition === false ? mb_strpos($folded, $found) : $phrasePosition;

            return [
                'rank' => match (true) {
                    $isWholePhrase => self::RANK_TEXT_WHOLE_PHRASE,
                    $phrasePosition !== false => self::RANK_TEXT_PHRASE,
                    default => self::RANK_TEXT_WORDS,
                },
                'hits' => substr_count($folded, $found),
                'snippet' => $this->snippet($text, $position, mb_strlen($found)),
                'fragment' => $this->fragment($text, $position, mb_strlen($found)),
            ];
        }

        return null;
    }

    /**
     * The result, linked to the place on the page when the words were found in its text.
     *
     * @param  array{type: string, title: string, url: string, image: ?string, meta: ?string}  $result
     * @param  array{rank: int, hits: int, snippet: ?array{before: string, match: string, after: string}, fragment: ?string}  $match
     * @return array<string, mixed>
     */
    protected function result(array $result, array $match): array
    {
        return [
            ...$result,
            'url' => $result['url'].($match['fragment'] ? '#:~:text='.$match['fragment'] : ''),
            'snippet' => $match['snippet'],
            'rank' => $match['rank'],
            'hits' => $match['hits'],
        ];
    }

    /**
     * @param  array<int, string>  $words
     */
    protected function containsAll(string $folded, array $words): bool
    {
        foreach ($words as $word) {
            if (! str_contains($folded, $word)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Lower case without accents, with typographic punctuation made plain.
     */
    protected function fold(string $text): string
    {
        return strtr(mb_strtolower($text), self::FOLDED_CHARACTERS);
    }

    /**
     * The field's value in the visitor's language and in English.
     *
     * @return array<int, mixed>
     */
    protected function fieldValues(Model $model, string $field): array
    {
        if (! $model->isTranslatableAttribute($field)) {
            return [$model->getAttribute($field)];
        }

        return array_map(
            fn (string $locale) => $model->getTranslation($field, $locale, false),
            array_values(array_unique([app()->getLocale(), Locales::default()])),
        );
    }

    /**
     * @return array<int, string>
     */
    protected function translations(Model $model, string $field): array
    {
        return array_values(array_filter(array_map(fn (mixed $value) => $this->plainText($value), $this->fieldValues($model, $field))));
    }

    /**
     * Everything readable in the fields, one text per language. The extra text is already
     * in the visitor's language.
     *
     * @param  array<int, string>  $fields
     * @return array<int, string>
     */
    protected function readableText(Model $model, array $fields, string $extraText = ''): array
    {
        $texts = [];

        foreach ($fields as $field) {
            foreach ($this->fieldValues($model, $field) as $language => $value) {
                $texts[$language] = trim(($texts[$language] ?? '').' '.$this->plainText($value));
            }
        }

        $texts[0] = trim(($texts[0] ?? '').' '.$extraText);

        return array_values(array_filter($texts));
    }

    /**
     * Text as a visitor reads it: without tags or entities and, for lists and tables such as
     * itineraries, FAQs and key facts, only the values and never the keys.
     */
    protected function plainText(mixed $value): string
    {
        if (is_array($value)) {
            return collect(Arr::flatten($value))
                ->filter(fn (mixed $item) => is_string($item))
                ->map(fn (string $item) => $this->plainText($item))
                ->implode(' ');
        }

        if (! is_string($value)) {
            return '';
        }

        $html = preg_replace('~<(script|style|template)\b.*?</\1>~is', ' ', $value) ?? $value;
        $html = preg_replace('~</?(?:p|div|li|ul|ol|h[1-6]|tr|td|th|br|hr|section|article|aside|blockquote|table|strong|a|button)\b[^>]*>~i', ' $0 ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $text)) ?? $text;

        // The company name contains "Serengeti": leave it out of the searchable text, so a
        // search for the park does not find every page that merely names the company.
        $text = preg_replace('/\bSerengeti[\s-]Kingdom(?:[\s-]Adventures)?\b/iu', ' ', $text) ?? $text;

        return trim(preg_replace('/\s+([,.;:!?])/u', '$1', $text) ?? $text);
    }

    /**
     * A few words on either side of what was found.
     *
     * @return array{before: string, match: string, after: string}
     */
    protected function snippet(string $text, int $position, int $length): array
    {
        $start = max(0, $position - 70);
        $before = mb_substr($text, $start, $position - $start);
        $after = mb_substr($text, $position + $length, 110);

        if ($start > 0) {
            $before = '…'.(preg_replace('/^\S*\s/u', '', $before) ?? $before);
        }

        if ($position + $length + 110 < mb_strlen($text)) {
            $after = (preg_replace('/\s\S*$/u', '', $after) ?? $after).'…';
        }

        return ['before' => $before, 'match' => mb_substr($text, $position, $length), 'after' => $after];
    }

    /**
     * What the browser scrolls to: what was found and the next few words of its sentence, so
     * that a common word lands on this place rather than on its first mention. Browsers
     * without text fragments simply open the page.
     */
    protected function fragment(string $text, int $position, int $length): string
    {
        preg_match('/^[^.!?:;,()\[\]"]*/u', mb_substr($text, $position + $length, 60), $restOfSentence);

        $words = preg_split('/\s+/u', $restOfSentence[0] ?? '') ?: [];
        array_pop($words);

        $target = mb_substr($text, $position, $length).implode(' ', array_slice($words, 0, 5));

        return str_replace('-', '%2D', rawurlencode(trim($target)));
    }

    protected function image(mixed $model, string $collection): ?string
    {
        $media = $model->getFirstMedia($collection);

        return $media ? MediaPreview::url($media, 'thumb') : null;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function tours(string $needle, int $limit): Collection
    {
        return $this->find(Tour::query()->where('is_published', true), $needle, 'name', ['overview', 'itinerary', 'inclusions', 'exclusions', 'fitness_requirements', 'what_to_bring'], $limit, fn (Tour $tour) => [
            'type' => match ($tour->type) {
                'trekking' => __('Kilimanjaro climb'),
                'zanzibar' => __('Zanzibar holiday'),
                default => __('Safari'),
            },
            'title' => $tour->name,
            'url' => route(match ($tour->type) {
                'trekking' => 'trekking.show', 'zanzibar' => 'zanzibar.show', default => 'tours.show'
            }, $tour->slug),
            'image' => $this->image($tour, 'featured_image'),
            'meta' => implode(' · ', array_filter([
                $tour->duration_days ? __(':count Days', ['count' => $tour->duration_days]) : null,
                $tour->priceLabel() ? __('From :price', ['price' => Str::before($tour->priceLabel(), ' ')]) : null,
            ])) ?: null,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function bikeRides(string $needle, int $limit): Collection
    {
        return $this->find(BikeRide::query()->where('is_published', true), $needle, 'name', ['overview', 'itinerary', 'exclusions', 'fitness_requirements', 'what_to_bring'], $limit, fn (BikeRide $ride) => [
            'type' => __('Bike ride'),
            'title' => $ride->name,
            'url' => route('cycling.show', $ride->slug),
            'image' => $this->image($ride, 'featured_image'),
            'meta' => $ride->rideDistanceLabel(),
        ], fn (BikeRide $ride) => implode(' ', $ride->includedItems()));
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function destinations(string $needle, int $limit): Collection
    {
        return $this->find(Destination::query()->where('is_published', true), $needle, 'name', ['tagline', 'description', 'highlights', 'best_time_to_visit', 'key_facts', 'faqs'], $limit, fn (Destination $destination) => [
            'type' => __('Destination'),
            'title' => $destination->name,
            'url' => route('destinations.show', $destination->slug),
            'image' => $this->image($destination, 'gallery'),
            'meta' => $destination->tagline ? Str::limit(strip_tags($destination->tagline), 80) : null,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function mountains(string $needle, int $limit): Collection
    {
        return $this->find(Mountain::query()->where('is_published', true), $needle, 'name', ['tagline', 'summary', 'description', 'location', 'best_time', 'key_facts', 'faqs'], $limit, fn (Mountain $mountain) => [
            'type' => __('Mountain'),
            'title' => $mountain->name,
            'url' => route('mountains.show', $mountain->slug),
            'image' => $this->image($mountain, 'hero'),
            'meta' => $mountain->elevation_m ? Altitude::number($mountain->elevation_m).' m' : null,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function routes(string $needle, int $limit): Collection
    {
        $query = MountainRoute::query()
            ->where('is_published', true)
            ->whereHas('mountain', fn (Builder $query) => $query->where('is_published', true))
            ->with('mountain');

        return $this->find($query, $needle, 'name', ['nickname', 'tagline', 'summary', 'description', 'start_point', 'end_point', 'best_for', 'highlights', 'considerations', 'itinerary', 'faqs'], $limit, fn (MountainRoute $route) => [
            'type' => __('Climbing route'),
            'title' => $route->name,
            'url' => route('mountains.routes.show', [$route->mountain->slug, $route->slug]),
            'image' => $this->image($route, 'hero'),
            'meta' => $route->mountain->name,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function lodges(string $needle, int $limit): Collection
    {
        return $this->find(Accommodation::query()->where('is_published', true)->with('destination'), $needle, 'name', ['description', 'amenities'], $limit, fn (Accommodation $lodge) => [
            'type' => __('Accommodation'),
            'title' => $lodge->name,
            'url' => route('accommodation.show', $lodge->slug),
            'image' => $this->image($lodge, 'gallery'),
            'meta' => $lodge->destination?->name,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function addOns(string $needle, int $limit): Collection
    {
        return $this->find(AddOn::query()->where('is_published', true), $needle, 'name', ['tagline', 'summary', 'description', 'key_facts', 'inclusions', 'faqs'], $limit, fn (AddOn $addOn) => [
            'type' => __('Add-on'),
            'title' => $addOn->name,
            'url' => route('add-ons.show', $addOn->slug),
            'image' => $this->image($addOn, 'featured_image'),
            'meta' => $addOn->priceLabel() ? __(':price per person', ['price' => $addOn->priceLabel()]) : null,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function cultures(string $needle, int $limit): Collection
    {
        return $this->find(Culture::query()->where('is_published', true), $needle, 'name', ['tagline', 'summary', 'description', 'key_facts', 'faqs'], $limit, fn (Culture $culture) => [
            'type' => __('Culture'),
            'title' => $culture->name,
            'url' => route('culture.show', $culture->slug),
            'image' => $this->image($culture, 'featured_image'),
            'meta' => $culture->tagline ? Str::limit(strip_tags($culture->tagline), 80) : null,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function posts(string $needle, int $limit): Collection
    {
        $query = BlogPost::query()
            ->where('is_published', true)
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->latest('published_at');

        return $this->find($query, $needle, 'title', ['excerpt', 'body'], $limit, fn (BlogPost $post) => [
            'type' => __('Blog'),
            'title' => $post->title,
            'url' => route('blog.show', $post->slug),
            'image' => $this->image($post, 'featured_image'),
            'meta' => $post->published_at?->translatedFormat('j F Y'),
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function pages(string $needle, int $limit): Collection
    {
        return $this->find(Page::query()->where('is_published', true), $needle, 'title', ['body'], $limit, fn (Page $page) => [
            'type' => __('Page'),
            'title' => $page->title,
            'url' => route('pages.show', $page->slug),
            'image' => $this->image($page, 'featured_image'),
            'meta' => null,
        ], fn (Page $page) => $this->bespokePageText($page));
    }

    /**
     * The main pages that are not records, found by their name, a few words about them or,
     * where the page is written in its view, its text.
     *
     * @return Collection<int, array<string, mixed>>
     */
    protected function staticPages(string $needle): Collection
    {
        $pages = [
            [__('Kilimanjaro Packing List'), route('packing-list'), 'packing list gear kit checklist pdf clothing boots sleeping bag what to bring', 'packing-list.show'],
            [__('Plan Your Safari'), route('plan-safari'), 'plan quote enquiry inquiry request book booking price'],
            [__('Safari Tours'), route('tours.index'), 'safari tours game drive wildlife'],
            [__('Kilimanjaro Trekking'), route('trekking.index'), 'kilimanjaro trek trekking climb climbing hike'],
            [__('Zanzibar Holidays'), route('zanzibar.index'), 'zanzibar beach island holiday'],
            [__('Destinations'), route('destinations.index'), 'destinations parks national park'],
            [__('Accommodation'), route('accommodation.index'), 'accommodation lodge lodges camp camps hotel'],
            [__('Mountains'), route('mountains.index'), 'mountains climb meru lengai hanang'],
            [__('Cycling'), route('cycling.index'), 'cycling bike bikes bicycle ride'],
            [__('Add-ons'), route('add-ons.index'), 'add-ons extras balloon town tour'],
            [__('Cultures of Tanzania'), route('culture.index'), 'culture cultures tribes people maasai datoga hadzabe'],
            [__('Safari Blog'), route('blog.index'), 'blog stories articles news'],
            [__('Resources'), route('resources.index'), 'resources media kit press kit logo logos brand photos images videos brochure brochures downloads'],
            [__('Your Wishlist'), route('wishlist.show'), 'wishlist favourites favorites saved'],
        ];

        return collect($pages)
            ->map(function (array $page) use ($needle): ?array {
                $match = str_contains($page[2], $needle)
                    ? ['rank' => self::RANK_TITLE_WORDS, 'hits' => 0, 'snippet' => null, 'fragment' => null]
                    : $this->match($needle, [$page[0]], fn (): array => isset($page[3]) ? array_filter([$this->renderedText($page[3])]) : []);

                return $match
                    ? $this->result(['type' => __('Page'), 'title' => $page[0], 'url' => $page[1], 'image' => null, 'meta' => null], $match)
                    : null;
            })
            ->filter()
            ->values();
    }

    /**
     * The words a bespoke page keeps in its Blade view rather than in its body.
     */
    protected function bespokePageText(Page $page): string
    {
        $view = "pages.bespoke.{$page->slug}";

        if (! view()->exists($view)) {
            return '';
        }

        return $this->renderedText($view, ['page' => $page, 'heroImage' => null, 'heroAlt' => $page->title]);
    }

    /**
     * The readable words of a view, kept for a while because rendering takes far longer than
     * searching. Only the page's main content counts, not the menu and footer around it. A
     * view that cannot be rendered is left out rather than breaking the search.
     *
     * @param  array<string, mixed>  $data
     */
    protected function renderedText(string $view, array $data = []): string
    {
        $key = 'site-search:view:'.app()->getLocale().':'.$view.':'.filemtime(view()->getFinder()->find($view));

        return Cache::remember($key, self::RENDERED_TEXT_TTL_SECONDS, function () use ($view, $data): string {
            $html = rescue(fn () => view($view, $data)->render(), '', false);

            if (preg_match('~<main\b[^>]*>(.*)</main>~is', $html, $main)) {
                $html = $main[1];
            }

            return $this->plainText($html);
        });
    }
}

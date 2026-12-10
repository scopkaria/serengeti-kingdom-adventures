<?php

namespace App\Support\Seo;

use App\Models\SeoReport;
use App\Support\Locales;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Analyses public pages and saves the result (one SeoReport per page and language).
 * Pages are rendered exactly as visitors get them, so the analysis covers the real title,
 * meta tags, headings, text, images and links rather than the admin form's fields.
 */
class SeoAuditor
{
    /**
     * Keys queued for analysis at the end of this request.
     *
     * @var array<string, true>
     */
    protected static array $queued = [];

    /**
     * Normalized keyphrase => labels of the pages using it, per language.
     *
     * @var array<string, array<string, array<int, array{key: string, label: string}>>>
     */
    protected array $keyphraseIndex = [];

    public function __construct(
        protected PageRenderer $renderer,
        protected ContentAnalyzer $analyzer,
    ) {}

    /**
     * Analyses a page in every language (or the given ones).
     *
     * @param  array<int, string>|null  $locales
     * @return Collection<int, SeoReport>
     */
    public function audit(SeoTarget $target, ?array $locales = null): Collection
    {
        if (! $target->isPublished()) {
            SeoReport::query()->where('page_key', $target->key)->delete();

            return collect();
        }

        return collect($locales ?? array_keys(Locales::all()))
            ->map(fn (string $locale) => $this->auditLocale($target, $locale));
    }

    public function auditLocale(SeoTarget $target, string $locale): SeoReport
    {
        $url = $target->url($locale);
        $keyphrase = $target->focusKeyphrase($locale);

        try {
            $rendered = $this->renderer->render($url);
        } catch (Throwable $exception) {
            report($exception);
            $rendered = ['status' => 500, 'html' => ''];
        }

        $attributes = [
            'label' => $target->label(),
            'page_type' => $target->typeLabel(),
            'url' => $url,
            'status_code' => $rendered['status'],
            'focus_keyphrase' => $keyphrase,
            'analyzed_at' => now(),
        ] + $target->subjectColumns();

        if ($rendered['status'] !== 200) {
            $attributes += ['seo_score' => null, 'readability_score' => null, 'word_count' => 0, 'checks' => null, 'issues' => null, 'title' => null, 'meta_description' => null];
        } else {
            $page = PageSnapshot::fromHtml($rendered['html'], $url);
            $seo = $this->analyzer->seoChecks(
                $page,
                $keyphrase,
                $locale,
                checkSlug: $locale === Locales::default(),
                otherPagesWithKeyphrase: $keyphrase ? $this->otherPagesUsing($keyphrase, $locale, $target->key) : [],
            );
            $readability = $this->analyzer->readabilityChecks($page, $locale);

            $attributes += [
                'title' => $page->title,
                'meta_description' => $page->metaDescription,
                'seo_score' => ContentAnalyzer::score($seo),
                'readability_score' => ContentAnalyzer::score($readability),
                'word_count' => Text::wordCount($page->text()),
                'checks' => ['seo' => $seo, 'readability' => $readability],
                'issues' => ','.collect([...$seo, ...$readability])->where('status', '!=', SeoReport::GOOD)->pluck('id')->implode(',').',',
            ];
        }

        return SeoReport::query()->updateOrCreate(['page_key' => $target->key, 'locale' => $locale], $attributes);
    }

    /**
     * Analyses every public page in every language.
     *
     * @param  (callable(SeoTarget): void)|null  $progress
     */
    public function auditAll(?callable $progress = null): int
    {
        $targets = SeoTarget::all();

        // Forget pages that no longer exist or were unpublished.
        SeoReport::query()->whereNotIn('page_key', $targets->pluck('key'))->delete();

        foreach ($targets as $target) {
            $this->audit($target);

            if ($progress) {
                $progress($target);
            }
        }

        return $targets->count();
    }

    /**
     * Re-analyses a page once the current response has been sent, so saving in the admin
     * stays fast. Not used from the console, where seo:analyze does the work.
     */
    public static function queue(SeoTarget $target): void
    {
        if (app()->runningInConsole() || isset(static::$queued[$target->key])) {
            return;
        }

        if (! static::$queued) {
            app()->terminating(function () {
                ignore_user_abort(true);
                // Raise a web request's time limit; never add one where there is none (the console).
                if ((int) ini_get('max_execution_time') !== 0) {
                    @set_time_limit(300);
                }

                $auditor = app(static::class);
                $keys = array_keys(static::$queued);
                static::$queued = [];

                foreach ($keys as $key) {
                    if ($target = SeoTarget::fromKey($key)) {
                        $auditor->audit($target);
                    }
                }
            });
        }

        static::$queued[$target->key] = true;
    }

    /**
     * @return array<int, string>
     */
    protected function otherPagesUsing(string $keyphrase, string $locale, string $exceptKey): array
    {
        $this->keyphraseIndex[$locale] ??= $this->buildKeyphraseIndex($locale);

        return collect($this->keyphraseIndex[$locale][Text::normalize($keyphrase)] ?? [])
            ->reject(fn (array $page) => $page['key'] === $exceptKey)
            ->pluck('label')
            ->values()
            ->all();
    }

    /**
     * @return array<string, array<int, array{key: string, label: string}>>
     */
    protected function buildKeyphraseIndex(string $locale): array
    {
        $index = [];

        foreach (array_keys(StaticPages::PAGES) as $key) {
            if ($phrase = StaticPages::focusKeyphrase($key, $locale)) {
                $index[Text::normalize($phrase)][] = ['key' => $key, 'label' => StaticPages::PAGES[$key]['label']];
            }
        }

        foreach (array_keys(SeoTarget::MODELS) as $class) {
            $class::query()->whereNotNull('focus_keyphrase')->each(function ($model) use (&$index, $locale) {
                if ($phrase = $model->focusKeyphrase($locale)) {
                    $target = SeoTarget::forModel($model);
                    $index[Text::normalize($phrase)][] = ['key' => $target->key, 'label' => $target->label()];
                }
            });
        }

        return $index;
    }
}

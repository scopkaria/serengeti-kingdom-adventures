<?php

namespace App\Filament\Widgets;

use App\Support\Locales;
use App\Support\Seo\SeoTarget;
use App\Support\Translations;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

/**
 * How much of the site is translated into each language (pages whose title and main
 * text both exist in that language).
 */
class TranslationProgressWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.translation-progress';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 1];

    /**
     * @return array<string, array{name: string, done: int, total: int, percent: int}>
     */
    public function getProgress(): array
    {
        return Cache::remember('admin:translation-progress', now()->addMinutes(10), function (): array {
            $total = 0;
            $done = array_fill_keys(array_keys(Locales::all()), 0);

            foreach (array_keys(SeoTarget::MODELS) as $class) {
                $class::query()->each(function ($record) use (&$total, &$done) {
                    $total++;

                    foreach (array_keys($done) as $locale) {
                        $done[$locale] += Translations::isComplete($record, $locale) ? 1 : 0;
                    }
                });
            }

            $progress = [];

            foreach (Locales::all() as $locale => $details) {
                $progress[$locale] = [
                    'name' => $details['name'],
                    'done' => $done[$locale],
                    'total' => $total,
                    'percent' => $total ? (int) floor($done[$locale] / $total * 100) : 100,
                ];
            }

            return $progress;
        });
    }
}

<?php

namespace App\Support\Seo;

use App\Models\Setting;
use App\Support\AdminBar;
use Illuminate\Http\Request;

/**
 * Head-tag decisions for the page being rendered that the page's own view does not make:
 * which share image to use, and whether settings hide a static page from search engines.
 */
class SeoMeta
{
    public static function target(Request $request): ?SeoTarget
    {
        $route = $request->route();

        if (! $route?->getName()) {
            return null;
        }

        $models = [];

        foreach (AdminBar::BINDINGS as $name => $class) {
            if (($value = $route->parameter($name)) instanceof $class) {
                $models[$name] = $value;
            }
        }

        return SeoTarget::fromRoute($route->getName(), $models);
    }

    /**
     * The share image: the page's uploaded share image, else its main photo (or the photo
     * the view suggests), else the site default, else the logo.
     *
     * @return array{url: string, width: int|null, height: int|null}|null
     */
    public static function image(?SeoTarget $target, ?string $suggested): ?array
    {
        $uploaded = $target?->isStatic() ? StaticPages::ogImageUrl($target->key) : $target?->model?->getFirstMedia('og_image');

        if ($uploaded) {
            return ['url' => is_string($uploaded) ? $uploaded : ($uploaded->hasGeneratedConversion('og') ? $uploaded->getUrl('og') : $uploaded->getUrl()), 'width' => 1200, 'height' => 630];
        }

        $url = ($target && ! $target->isStatic() ? $target->model->seoImageUrl() : null)
            ?? $suggested
            ?? StaticPages::defaultOgImageUrl()
            ?? Setting::logoUrl();

        return $url ? ['url' => $url, 'width' => null, 'height' => null] : null;
    }

    public static function isNoindex(?SeoTarget $target): bool
    {
        return $target?->isStatic() ? StaticPages::isNoindex($target->key) : false;
    }
}

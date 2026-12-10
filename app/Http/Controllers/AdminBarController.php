<?php

namespace App\Http\Controllers;

use App\Support\AdminBar;
use App\Support\Locales;
use App\Support\Seo\SeoTarget;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The admin toolbar for the page the admin is looking at (see App\Support\AdminBar).
 * Never cached; guests get an empty 204 and the toolbar is never shown to them.
 */
class AdminBarController extends Controller
{
    public function __invoke(Request $request): Response
    {
        if (! auth('web')->check()) {
            return response()->noContent();
        }

        $context = json_decode((string) $request->query('context'), true);
        [$routeName, $models] = AdminBar::resolve(is_array($context) ? $context : []);
        $locale = is_array($context) && array_key_exists((string) ($context['locale'] ?? ''), Locales::all())
            ? $context['locale']
            : Locales::default();

        $report = $routeName ? AdminBar::seoReport($routeName, $models, $locale) : null;

        return response()->view('components.admin-bar', [
            'edit' => $routeName ? AdminBar::editLink($routeName, $models) : null,
            'manage' => $routeName ? AdminBar::manageLink($routeName) : null,
            'report' => $report,
            'reportUrl' => $report ? SeoTarget::fromRoute($routeName, $models)?->editUrl() : null,
        ]);
    }
}

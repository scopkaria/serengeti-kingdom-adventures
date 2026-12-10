<?php

use App\Http\Controllers\AccommodationController;
use App\Http\Controllers\AddOnController;
use App\Http\Controllers\AdminBarController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CultureController;
use App\Http\Controllers\CyclingController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\MountainController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PackingListController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PlanSafariController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SharedWishlistController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\WishlistSignInController;
use App\Http\Middleware\PreventPageCaching;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ShowAltitudesInFeet;
use App\Http\Middleware\ShowDistancesInMiles;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// Not language-specific.
Route::post('/inquiries', [InquiryController::class, 'store'])->name('inquiries.store');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/sitemap.xsl', [SeoController::class, 'sitemapStylesheet'])->name('sitemap.stylesheet');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/admin-bar', AdminBarController::class)->middleware(PreventPageCaching::class)->name('admin-bar');

// Every public page lives under a language prefix: /en, /fr, /de, /es. Old un-prefixed
// addresses are redirected to /en by RedirectToLocalizedPath.
Route::prefix('{locale}')
    ->where(['locale' => implode('|', array_keys(config('localization.locales')))])
    ->middleware([SetLocale::class, ShowDistancesInMiles::class])
    ->group(function () {
        Route::get('/', HomeController::class)->name('home');

        Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
        Route::get('/destinations/{destination:slug}', [DestinationController::class, 'show'])->name('destinations.show');

        Route::get('/tours', [TourController::class, 'safari'])->name('tours.index');
        Route::get('/tours/{tour:slug}', [TourController::class, 'showSafari'])->name('tours.show');

        Route::get('/trekking', [TourController::class, 'trekking'])->name('trekking.index');
        Route::get('/trekking/{tour:slug}', [TourController::class, 'showTrekking'])->middleware(ShowAltitudesInFeet::class)->name('trekking.show');

        Route::get('/zanzibar', [TourController::class, 'zanzibar'])->name('zanzibar.index');
        Route::get('/zanzibar/{tour:slug}', [TourController::class, 'showZanzibar'])->name('zanzibar.show');

        Route::get('/cycling', [CyclingController::class, 'index'])->middleware(ShowAltitudesInFeet::class)->name('cycling.index');
        Route::get('/cycling/{bikeRide:slug}', [CyclingController::class, 'show'])->middleware(ShowAltitudesInFeet::class)->name('cycling.show');

        Route::get('/add-ons', [AddOnController::class, 'index'])->name('add-ons.index');
        Route::get('/add-ons/{addOn:slug}', [AddOnController::class, 'show'])->name('add-ons.show');

        Route::get('/culture', [CultureController::class, 'index'])->name('culture.index');
        Route::get('/culture/{culture:slug}', [CultureController::class, 'show'])->name('culture.show');

        Route::get('/accommodation', [AccommodationController::class, 'index'])->name('accommodation.index');
        Route::get('/accommodation/{accommodation:slug}', [AccommodationController::class, 'show'])->name('accommodation.show');

        Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
        Route::get('/blog/{blogPost:slug}', [BlogController::class, 'show'])->name('blog.show');

        Route::get('/mountains', [MountainController::class, 'index'])->middleware(ShowAltitudesInFeet::class)->name('mountains.index');
        Route::get('/mountains/{mountain:slug}', [MountainController::class, 'show'])->middleware(ShowAltitudesInFeet::class)->name('mountains.show');
        Route::get('/mountains/{mountain:slug}/{route:slug}', [MountainController::class, 'route'])->scopeBindings()->middleware(ShowAltitudesInFeet::class)->name('mountains.routes.show');

        Route::get('/plan-safari', [PlanSafariController::class, 'show'])->name('plan-safari');

        // The Kilimanjaro packing list, and its free PDF in exchange for a name and email.
        Route::get('/kilimanjaro-packing-list', [PackingListController::class, 'show'])->middleware(ShowAltitudesInFeet::class)->name('packing-list');
        Route::post('/kilimanjaro-packing-list/guide', [PackingListController::class, 'requestGuide'])->withoutMiddleware(PreventRequestForgery::class)->middleware('throttle:newsletter')->name('packing-list.request');
        Route::get('/kilimanjaro-packing-list/guide.pdf', [PackingListController::class, 'download'])->middleware(['signed', PreventPageCaching::class])->name('packing-list.download');

        // Resources: marketing material to download (logos, photos, videos), open to subscribers.
        // The form posts from the cached page, so like the newsletter it has no CSRF token.
        Route::get('/resources', [ResourceController::class, 'index'])->name('resources.index');
        Route::post('/resources/unlock', [ResourceController::class, 'unlock'])->withoutMiddleware(PreventRequestForgery::class)->middleware('throttle:newsletter')->name('resources.unlock');
        Route::get('/resources/{download}/download', [ResourceController::class, 'download'])->whereNumber('download')->middleware(PreventPageCaching::class)->name('resources.download');

        // Site search: the results page, and suggestions while typing in the menu.
        Route::get('/search', [SearchController::class, 'index'])->name('search');
        Route::get('/search/suggest', [SearchController::class, 'suggest'])->middleware('throttle:search')->name('search.suggest');

        // Newsletter: the popup and footer forms post here from cached pages, so there is no
        // fresh CSRF token to check (a honeypot and rate limit keep robots out instead).
        // The unsubscribe link is signed; mail apps "one-click" unsubscribe with a POST.
        Route::post('/newsletter', [NewsletterController::class, 'subscribe'])->withoutMiddleware(PreventRequestForgery::class)->middleware('throttle:newsletter')->name('newsletter.subscribe');
        Route::get('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'confirmUnsubscribe'])->middleware(['signed', PreventPageCaching::class])->name('newsletter.unsubscribe');
        Route::post('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'unsubscribe'])->withoutMiddleware(PreventRequestForgery::class)->middleware(['signed', PreventPageCaching::class])->name('newsletter.unsubscribe.confirm');

        // Wishlist: personal, so never cached (PreventPageCaching). Travellers sign in with a
        // single-use emailed link; each action checks the "traveller" guard itself.
        Route::prefix('wishlist')->name('wishlist.')->middleware(PreventPageCaching::class)->group(function () {
            Route::get('/', [WishlistController::class, 'show'])->name('show');
            Route::get('/state', [WishlistController::class, 'state'])->name('state');
            Route::post('/tours/{tour}', [WishlistController::class, 'toggle'])->whereNumber('tour')->middleware('throttle:wishlist')->name('toggle');
            Route::post('/quote', [WishlistController::class, 'requestQuote'])->middleware('throttle:wishlist')->name('quote');
            Route::post('/preferences', [WishlistController::class, 'updatePreferences'])->middleware('throttle:wishlist')->name('preferences');
            Route::delete('/', [WishlistController::class, 'destroy'])->middleware('throttle:wishlist')->name('destroy');

            Route::post('/sign-in', [WishlistSignInController::class, 'sendLink'])->middleware('throttle:wishlist-link')->name('sign-in');
            Route::get('/sign-in/{token}', [WishlistSignInController::class, 'confirm'])->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:wishlist-confirm')->name('confirm');
            Route::post('/sign-in/{token}', [WishlistSignInController::class, 'signIn'])->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:wishlist-confirm')->name('sign-in.complete');
            Route::post('/sign-out', [WishlistSignInController::class, 'signOut'])->name('sign-out');

            Route::post('/share', [SharedWishlistController::class, 'store'])->middleware('throttle:wishlist')->name('share');
            Route::delete('/share', [SharedWishlistController::class, 'destroy'])->middleware('throttle:wishlist')->name('share.destroy');
            Route::get('/shared/{token}', [SharedWishlistController::class, 'show'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:wishlist-confirm')->name('shared');
        });

        // Generic content pages (About Us, Contact Us, etc.) — kept last so it never
        // shadows the specific routes above.
        Route::get('/{page:slug}', [PageController::class, 'show'])->name('pages.show');
    });

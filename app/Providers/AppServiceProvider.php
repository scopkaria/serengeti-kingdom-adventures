<?php

namespace App\Providers;

use App\Filament\Support\MediaLibraryImageAction;
use App\Http\Middleware\PurgePageCache;
use App\Http\Middleware\RememberAdminSignIn;
use App\Http\Middleware\SetLocale;
use App\Models\Redirect;
use App\Models\SeoReport;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\TourCategory;
use App\Models\User;
use App\Support\Seo\SeoAuditor;
use App\Support\Seo\SeoTarget;
use App\Support\Seo\StaticPages;
use App\Support\SiteImages;
use App\Support\Translation\ClaudeTranslator;
use App\Support\Translation\Translator;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(Translator::class, fn () => new ClaudeTranslator(
            config('services.anthropic.key'),
            config('services.anthropic.model'),
            config('services.anthropic.effort'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Filament defaults uploads to the private "local" disk (FILESYSTEM_DISK), which the
        // web server can never serve, so uploaded logos and photos would 404. Media must be public.
        SpatieMediaLibraryFileUpload::configureUsing(fn (SpatieMediaLibraryFileUpload $component) => $component
            ->disk('public')
            ->conversionsDisk('public'));

        // Lists inside forms (itinerary days, FAQs, key facts) start empty, so a new record
        // can be saved without first deleting a blank, half-required entry.
        Repeater::configureUsing(fn (Repeater $repeater) => $repeater->defaultItems(0));

        // Rich-text editors: images come from the media library (as in WordPress), and any
        // file attached directly is stored publicly so it shows on the site.
        RichEditor::configureUsing(fn (RichEditor $editor) => $editor
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsVisibility('public')
            ->tools([
                RichEditorTool::make(MediaLibraryImageAction::NAME)
                    ->label('Media library')
                    ->icon(Heroicon::Photo)
                    ->action(arguments: '{ alt: $getEditor().getAttributes(\'image\')?.alt }'),
            ])
            ->registerActions([MediaLibraryImageAction::make()])
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'link'],
                ['h2', 'h3'],
                ['bulletList', 'orderedList', 'blockquote'],
                [MediaLibraryImageAction::NAME, 'table'],
                ['undo', 'redo'],
            ]));

        // Links generated outside a language-prefixed request (admin, Livewire updates, mail,
        // console) default to the main language; SetLocale overrides this per request.
        URL::defaults(['locale' => array_key_first(config('localization.locales'))]);

        // Livewire component updates re-apply the page's locale.
        Livewire::addPersistentMiddleware([SetLocale::class]);

        $this->configureWishlistRateLimits();
        $this->configureContentEvents();

        Blueprint::macro('seoFields', function () {
            /** @var Blueprint $this */
            $this->string('meta_title')->nullable();
            $this->string('meta_description', 500)->nullable();
            $this->string('og_image')->nullable();
            $this->string('canonical_url')->nullable();
            $this->boolean('noindex')->default(false);
        });
    }

    /**
     * Saving content clears the server's page cache (so edits show at once) and, for a
     * public page, refreshes its SEO analysis after the response is sent.
     */
    protected function configureContentEvents(): void
    {
        $mediaModel = config('media-library.media_model');
        $contentModels = [...array_keys(SeoTarget::MODELS), Setting::class, Testimonial::class, TeamMember::class, TourCategory::class, Redirect::class, $mediaModel];

        foreach ($contentModels as $class) {
            Event::listen(["eloquent.saved: {$class}", "eloquent.deleted: {$class}"], fn () => PurgePageCache::contentChanged());
        }

        foreach (array_keys(SeoTarget::MODELS) as $class) {
            Event::listen("eloquent.saved: {$class}", fn (Model $model) => SeoAuditor::queue(SeoTarget::forModel($model)));
            Event::listen("eloquent.deleted: {$class}", fn (Model $model) => SeoReport::query()->where('page_key', SeoTarget::forModel($model)->key)->delete());
        }

        // Settings named after a static page ("home_hero_heading", "blog_seo_title@fr"…)
        // change that page.
        Event::listen('eloquent.saved: '.Setting::class, function (Setting $setting) {
            foreach (array_keys(StaticPages::PAGES) as $key) {
                if (str_starts_with($setting->key, "{$key}_")) {
                    SeoAuditor::queue(SeoTarget::forStatic($key));
                }
            }
        });

        Event::listen(["eloquent.saved: {$mediaModel}", "eloquent.deleted: {$mediaModel}"], function () {
            StaticPages::forgetOgImages();
            SiteImages::flush();
        });

        Event::listen(Login::class, function (Login $event) {
            if ($event->guard === 'web' && $event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->guard === 'web') {
                Cookie::queue(Cookie::forget(RememberAdminSignIn::COOKIE));
            }
        });
    }

    /**
     * Sign-in links are emailed, so requesting them is limited per visitor and per address
     * (stops the form being used to flood someone's inbox); confirming a link and changing
     * the wishlist are limited too.
     */
    protected function configureWishlistRateLimits(): void
    {
        RateLimiter::for('wishlist-link', fn (Request $request) => [
            Limit::perMinute(5)->by('ip:'.$request->ip()),
            Limit::perHour(20)->by('ip:'.$request->ip()),
            Limit::perHour(5)->by('email:'.Str::lower(trim((string) $request->input('email')))),
        ]);

        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(90)->by($request->ip()));

        RateLimiter::for('newsletter', fn (Request $request) => [
            Limit::perMinute(5)->by('ip:'.$request->ip()),
            Limit::perHour(30)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('wishlist-confirm', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('wishlist', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user('traveller')?->getKey() ?: $request->ip()));
    }
}

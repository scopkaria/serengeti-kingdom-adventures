<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\SuperAdminLogin;
use App\Http\Middleware\LockSite;
use App\Http\Middleware\RememberAdminSignIn;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;

class AdminPanelProvider extends PanelProvider
{
    /**
     * The sidebar sections, in order.
     *
     * @var array<int, string>
     */
    public const NAVIGATION_GROUPS = ['Bookings', 'Trips', 'Mountains', 'Website', 'Blog & People', 'Marketing', 'Media', 'SEO', 'Settings'];

    /**
     * The sign-in pages live outside /admin: admins use /login (named "login", where
     * guests are sent), the super admin /scopz-login. They run with the panel's own
     * middleware, so Filament's sign-in (and two-factor challenge) works as usual.
     */
    public function boot(): void
    {
        Route::middleware(Filament::getPanel('admin')->getMiddleware())->group(function (): void {
            Route::get('login', Login::class)->name('login');
            Route::get('scopz-login', SuperAdminLogin::class)->name('super-admin.login');
        });
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->profile(isSimple: false)
            ->multiFactorAuthentication([
                AppAuthentication::make()
                    ->brandName('Serengeti Kingdom Adventures')
                    ->recoverable(),
            ])
            ->brandName('Serengeti Kingdom Adventures')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('favicon.ico'))
            ->colors([
                'primary' => Color::hex('#a5522a'),
                'gray' => Color::Stone,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->font('Montserrat')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString('<link rel="stylesheet" href="https://fonts.bunny.net/css?family=cormorant-garamond:400,500,500i,600&display=swap">'),
            )
            ->sidebarCollapsibleOnDesktop()
            ->collapsibleNavigationGroups()
            ->navigationGroups(array_map(fn (string $group) => NavigationGroup::make($group), self::NAVIGATION_GROUPS))
            ->maxContentWidth(Width::SevenExtraLarge)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->unsavedChangesAlerts()
            ->databaseTransactions()
            ->spa()
            ->plugin(SpatieTranslatablePlugin::make()->defaultLocales(array_keys(config('localization.locales'))))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->userMenuItems([
                'view-site' => Action::make('view-site')
                    ->label('Visit Site')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->url(fn () => route('home'), shouldOpenInNewTab: true)
                    ->sort(-2),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Also re-checked on the admin's Livewire requests, so a lock takes effect at once.
            ->middleware([LockSite::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
                RememberAdminSignIn::class,
            ]);
    }
}

<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\SiteLock;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Super admin only: takes the whole site offline, public pages and the admin, for every
 * other account and visitor (for example until full payment is received).
 */
class SiteLockSettings extends Page
{
    protected string $view = 'filament.pages.site-lock-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Site Lock';

    protected static ?int $navigationSort = 99;

    protected static ?string $title = 'Site Lock';

    protected static ?string $slug = 'site-lock';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->is_super_admin === true;
    }

    public function mount(): void
    {
        $this->form->fill([
            'locked' => SiteLock::isLocked(),
            'message' => Setting::get('site_lock_message'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Lock the website')
                    ->description('While locked, every visitor and every admin account except super admins sees only the message below, on the public site and in the admin. Super admins keep full access and can sign in at /scopz-login to unlock.')
                    ->components([
                        Toggle::make('locked')->label('Site is locked'),
                        Textarea::make('message')
                            ->label('Message shown while locked')
                            ->rows(3)
                            ->maxLength(1000)
                            ->placeholder(SiteLock::DEFAULT_MESSAGE),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        if ($state['locked'] ?? false) {
            SiteLock::lock($state['message'] ?? null);
            Notification::make()->title('The site is locked')->warning()->send();
        } else {
            SiteLock::unlock();
            Setting::set('site_lock_message', filled($state['message'] ?? null) ? trim($state['message']) : null);
            Notification::make()->title('The site is open')->success()->send();
        }
    }
}

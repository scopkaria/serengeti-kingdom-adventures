<?php

namespace App\Filament\Pages;

use App\Filament\Support\MediaField;
use App\Models\Setting;
use App\Support\ContactNumbers;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;

class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Site Settings';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public Setting $brandingSetting;

    protected static array $settingKeys = [
        'contact_email',
        'us_phone',
        'us_contact_name',
        'us_contact_role',
        'contact_phone',
        'address',
        'facebook_url',
        'instagram_url',
        'youtube_url',
        'tripadvisor_url',
        'linkedin_url',
        'google_url',
    ];

    public function mount(): void
    {
        $this->brandingSetting = Setting::branding();

        $values = [];

        $defaults = [
            'us_phone' => ContactNumbers::US_DEFAULT,
            'us_contact_name' => '',
            'us_contact_role' => '',
            'contact_phone' => ContactNumbers::TANZANIA_DEFAULT,
        ];

        foreach (static::$settingKeys as $key) {
            $values[$key] = Setting::get($key, $defaults[$key] ?? null);
        }

        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->record($this->brandingSetting)
            ->components([
                Section::make('Branding')
                    ->components([
                        MediaField::make('logo', 'Logo'),
                    ]),
                Section::make('Contact details')
                    ->columns(2)
                    ->components([
                        TextInput::make('contact_email')
                            ->label('Contact email')
                            ->email(),
                        TextInput::make('us_phone')
                            ->label('USA / overseas phone (optional)')
                            ->helperText('Optional. When set it is shown first and used for every WhatsApp button; leave empty to use the Tanzania number.'),
                        TextInput::make('us_contact_name')
                            ->label('USA contact name'),
                        TextInput::make('us_contact_role')
                            ->label('USA contact role'),
                        TextInput::make('contact_phone')
                            ->label('Tanzania office phone (main number)')
                            ->helperText('The main number, also used for WhatsApp when no overseas number is set.'),
                        TextInput::make('address')
                            ->label('Office address'),
                    ]),
                Section::make('Social media')
                    ->description('Shown as icons in the top ribbon, the footer, the mobile menu and every email. Leave a field empty to hide that icon.')
                    ->columns(2)
                    ->components([
                        TextInput::make('facebook_url')->url()->label('Facebook URL'),
                        TextInput::make('instagram_url')->url()->label('Instagram URL'),
                        TextInput::make('linkedin_url')->url()->label('LinkedIn URL'),
                        TextInput::make('tripadvisor_url')->url()->label('TripAdvisor URL'),
                        TextInput::make('google_url')->url()->label('Google (Business Profile / reviews) URL'),
                        TextInput::make('youtube_url')->url()->label('YouTube URL'),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach ($state as $key => $value) {
            if ($key === 'logo') {
                continue;
            }

            Setting::set($key, $value);
        }

        $this->form->saveRelationships();

        Cache::forget('setting:logo_url');

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }
}

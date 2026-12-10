<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Brevo;
use App\Support\Locales;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Newsletter and email marketing: the Brevo connection, how campaigns are sent, the
 * automatic blog post emails, and the newsletter popup.
 */
class EmailMarketingSettings extends Page
{
    public const DEFAULT_POPUP_TITLE = 'Stories from the wild, in your inbox';

    public const DEFAULT_POPUP_TEXT = 'New journeys, seasonal offers and stories from our guides in Tanzania, a few times a month.';

    protected string $view = 'filament.pages.seo-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Email Marketing';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Email Marketing Settings';

    public ?array $data = [];

    /**
     * @var array<int, string>
     */
    protected const KEYS = [
        'brevo_list_id', 'newsletter_sender_name', 'newsletter_sender_email', 'newsletter_send_via',
        'newsletter_blog_emails', 'newsletter_popup_enabled', 'newsletter_popup_delay', 'newsletter_popup_frequency_days',
    ];

    /**
     * @var array<int, string>
     */
    protected const LOCALIZED_KEYS = ['newsletter_popup_title', 'newsletter_popup_text'];

    public function mount(): void
    {
        $values = [];

        foreach (static::KEYS as $key) {
            $values[$key] = Setting::get($key);
        }

        $values['newsletter_send_via'] = $values['newsletter_send_via'] ?: 'website';
        $values['newsletter_blog_emails'] = filter_var($values['newsletter_blog_emails'] ?? true, FILTER_VALIDATE_BOOL);
        $values['newsletter_popup_enabled'] = filter_var($values['newsletter_popup_enabled'] ?? true, FILTER_VALIDATE_BOOL);
        $values['newsletter_popup_delay'] ??= 25;
        $values['newsletter_popup_frequency_days'] ??= 7;

        foreach (static::LOCALIZED_KEYS as $key) {
            foreach (array_keys(Locales::all()) as $locale) {
                $values["{$key}_{$locale}"] = Setting::get(Setting::localeKey($key, $locale));
            }
        }

        $this->form->fill($values);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testBrevo')
                ->label('Test the Brevo connection')
                ->icon(Heroicon::OutlinedSignal)
                ->color('gray')
                ->visible(fn () => filled(Brevo::apiKey()))
                ->action(function (): void {
                    try {
                        $account = app(Brevo::class)->account();
                        Notification::make()->title('Connected to Brevo')->body(trim(($account['companyName'] ?? '').' · '.($account['email'] ?? ''), ' ·'))->success()->send();
                    } catch (Throwable $exception) {
                        Notification::make()->title('Brevo did not accept the key')->body($exception->getMessage())->danger()->persistent()->send();
                    }
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $popupFields = [];

        foreach (Locales::all() as $locale => $details) {
            $isDefault = $locale === Locales::default();
            $popupFields[] = TextInput::make("newsletter_popup_title_{$locale}")
                ->label("Title ({$details['name']})")
                ->maxLength(100)
                ->placeholder($isDefault ? static::DEFAULT_POPUP_TITLE : 'Leave blank to use the translation of the English text.');
            $popupFields[] = Textarea::make("newsletter_popup_text_{$locale}")
                ->label("Text ({$details['name']})")
                ->rows(2)
                ->maxLength(300)
                ->placeholder($isDefault ? static::DEFAULT_POPUP_TEXT : 'Leave blank to use the translation of the English text.');
        }

        return $schema
            ->components([
                Section::make('Brevo')
                    ->description('Connect Brevo to keep your subscribers in a Brevo contact list, and optionally send campaigns through Brevo. In Brevo: Settings → SMTP & API → API keys → Generate a new API key. The list ID is shown under Contacts → Lists.')
                    ->columns(2)
                    ->components([
                        TextInput::make('brevo_api_key')
                            ->label('API key')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->placeholder(fn () => filled(Brevo::apiKey()) ? 'Saved. Type a new key to replace it.' : 'xkeysib-…')
                            ->helperText('Stored encrypted. Leave empty to keep the saved key.'),
                        TextInput::make('brevo_list_id')->label('Contact list ID')->numeric()->minValue(1)->placeholder('2'),
                        Toggle::make('brevo_forget_key')->label('Disconnect Brevo (remove the saved key)')->columnSpanFull()->visible(fn () => filled(Brevo::apiKey())),
                    ]),
                Section::make('Sending')
                    ->columns(2)
                    ->components([
                        TextInput::make('newsletter_sender_name')->label('Sender name')->maxLength(80)->placeholder(config('mail.from.name')),
                        TextInput::make('newsletter_sender_email')->label('Sender email')->email()->maxLength(255)->placeholder(config('mail.from.address'))
                            ->helperText('For Brevo campaigns this must be a verified sender in Brevo.'),
                        Radio::make('newsletter_send_via')
                            ->label('Send campaigns')
                            ->options([
                                'website' => 'From the website: each subscriber gets the email in their own language, with their own unsubscribe link',
                                'brevo' => 'Through Brevo: one campaign to your Brevo list (in English), with Brevo’s open and click statistics',
                            ])
                            ->columnSpanFull(),
                        Toggle::make('newsletter_blog_emails')
                            ->label('Email subscribers when a new blog post is published')
                            ->helperText('Sent once per post, when it is first published (scheduled posts on their publish date). Older posts are never sent.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Newsletter popup')
                    ->description('Asks visitors for their name and email. Never shown to someone who has subscribed, and only when no other popup is open.')
                    ->columns(2)
                    ->components([
                        Toggle::make('newsletter_popup_enabled')->label('Show the newsletter popup')->columnSpanFull(),
                        TextInput::make('newsletter_popup_delay')->label('Open after (seconds)')->numeric()->minValue(0)->maxValue(300)->required(),
                        TextInput::make('newsletter_popup_frequency_days')->label('Ask again after (days), if closed')->numeric()->minValue(1)->maxValue(365)->required(),
                        ...$popupFields,
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (static::KEYS as $key) {
            $value = $state[$key] ?? null;
            Setting::set($key, is_bool($value) ? ($value ? '1' : '0') : (filled($value) ? trim((string) $value) : null));
        }

        if ($state['brevo_forget_key'] ?? false) {
            Setting::set('brevo_api_key', null);
        } elseif (filled($state['brevo_api_key'] ?? null)) {
            Setting::set('brevo_api_key', Crypt::encryptString(trim($state['brevo_api_key'])));
        }

        foreach (static::LOCALIZED_KEYS as $key) {
            foreach (array_keys(Locales::all()) as $locale) {
                $value = $state["{$key}_{$locale}"] ?? null;
                Setting::set(Setting::localeKey($key, $locale), filled($value) ? trim($value) : null);
            }
        }

        $this->form->fill([...$state, 'brevo_api_key' => null, 'brevo_forget_key' => false]);

        Notification::make()->title('Email marketing settings saved')->success()->send();
    }
}

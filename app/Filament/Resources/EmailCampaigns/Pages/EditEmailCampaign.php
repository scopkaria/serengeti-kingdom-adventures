<?php

namespace App\Filament\Resources\EmailCampaigns\Pages;

use App\Filament\Resources\EmailCampaigns\EmailCampaignResource;
use App\Models\EmailCampaign;
use App\Support\CampaignSender;
use App\Support\Locales;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Throwable;

/**
 * @property EmailCampaign $record
 */
class EditEmailCampaign extends EditRecord
{
    protected static string $resource = EmailCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTest')
                ->label('Send a test')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->modalDescription('Save your changes first. The test shows exactly what subscribers will receive.')
                ->schema([
                    TextInput::make('email')->email()->required()->default(fn () => auth()->user()?->email),
                    Select::make('locale')
                        ->label('Language')
                        ->options(collect(Locales::all())->map(fn (array $locale) => $locale['name']))
                        ->default(fn () => $this->record->locale ?: Locales::default())
                        ->required()
                        ->visible(fn () => (bool) $this->record->blog_post_id),
                ])
                ->action(function (array $data): void {
                    try {
                        app(CampaignSender::class)->sendTest($this->record, $data['email'], $data['locale'] ?? $this->record->locale ?? Locales::default());
                        Notification::make()->title("Test sent to {$data['email']}")->success()->send();
                    } catch (Throwable $exception) {
                        Notification::make()->title('The test could not be sent')->body($exception->getMessage())->danger()->send();
                    }
                }),
            Action::make('send')
                ->label('Send to subscribers')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->visible(fn () => ! $this->record->isSent())
                ->requiresConfirmation()
                ->modalHeading('Send this email now?')
                ->modalDescription(fn () => CampaignSender::channelFor($this->record) === 'brevo'
                    ? 'It is sent through Brevo to everyone on your Brevo list. This cannot be undone.'
                    : 'It goes to '.$this->record->recipients()->count().' subscribers over the next few minutes. This cannot be undone.')
                ->modalSubmitActionLabel('Send now')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    app(CampaignSender::class)->send($this->record);
                    $this->record->refresh();

                    $this->record->status === 'failed'
                        ? Notification::make()->title('Sending failed')->body($this->record->error)->danger()->persistent()->send()
                        : Notification::make()->title('Campaign sent')->body("To {$this->record->recipients_count} subscribers.")->success()->send();

                    $this->redirect($this->getResource()::getUrl('edit', ['record' => $this->record]));
                }),
            DeleteAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Models\Subscriber;
use App\Support\Brevo;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageSubscribers extends ManageRecords
{
    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): StreamedResponse => static::exportCsv()),
            Action::make('syncAllToBrevo')
                ->label('Send all to Brevo')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->visible(fn () => Brevo::isConfigured())
                ->requiresConfirmation()
                ->modalDescription('Adds every current subscriber to your Brevo list (people already there are updated).')
                ->action(fn () => SubscriberResource::syncToBrevo(Subscriber::query()->active()->get())),
            CreateAction::make()
                ->label('Add subscriber')
                ->mutateDataUsing(fn (array $data): array => [...$data, 'subscribed_at' => now()]),
        ];
    }

    /**
     * Every current subscriber, for importing into another email tool.
     */
    public static function exportCsv(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['email', 'name', 'language', 'source', 'subscribed_at']);

            Subscriber::query()->active()->orderBy('id')->each(function (Subscriber $subscriber) use ($handle): void {
                fputcsv($handle, [$subscriber->email, $subscriber->name, $subscriber->locale, $subscriber->source, $subscriber->subscribed_at?->toDateTimeString()]);
            });

            fclose($handle);
        }, 'subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}

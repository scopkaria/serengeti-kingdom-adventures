<?php

namespace App\Filament\Resources\Subscribers;

use App\Filament\Resources\Subscribers\Pages\ManageSubscribers;
use App\Models\Subscriber;
use App\Support\Brevo;
use App\Support\Locales;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Newsletter subscribers: from the popup, the footer form and trip requests, or added here.
 */
class SubscriberResource extends Resource
{
    protected static ?string $model = Subscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Subscribers';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'email';

    public static function getNavigationBadge(): ?string
    {
        return (string) Subscriber::query()->active()->count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('name')->maxLength(100),
                Select::make('locale')
                    ->label('Language')
                    ->options(collect(Locales::all())->map(fn (array $locale) => $locale['name']))
                    ->default(Locales::default())
                    ->required()
                    ->helperText('Emails about new blog posts are sent in this language.'),
                Select::make('source')->options(Subscriber::SOURCES)->default('admin')->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('subscribed_at', 'desc')
            ->columns([
                TextColumn::make('email')->searchable()->sortable()->copyable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('locale')->label('Language')->badge()->formatStateUsing(fn (string $state) => strtoupper($state)),
                TextColumn::make('source')->formatStateUsing(fn (string $state) => Subscriber::SOURCES[$state] ?? $state)->toggleable(),
                TextColumn::make('status')
                    ->state(fn (Subscriber $record): string => $record->isActive() ? 'Subscribed' : 'Unsubscribed')
                    ->badge()
                    ->color(fn (string $state) => $state === 'Subscribed' ? 'success' : 'gray'),
                TextColumn::make('subscribed_at')->label('Since')->date()->sortable(),
                IconColumn::make('brevo_synced_at')->label('In Brevo')->boolean()->state(fn (Subscriber $record) => $record->brevo_synced_at !== null)->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('active')
                    ->label('Status')
                    ->trueLabel('Subscribed')
                    ->falseLabel('Unsubscribed')
                    ->default(true)
                    ->queries(
                        true: fn (Builder $query) => $query->whereNull('unsubscribed_at'),
                        false: fn (Builder $query) => $query->whereNotNull('unsubscribed_at'),
                        blank: fn (Builder $query) => $query,
                    ),
                SelectFilter::make('locale')->label('Language')->options(collect(Locales::all())->map(fn (array $locale) => $locale['name'])),
                SelectFilter::make('source')->options(Subscriber::SOURCES),
            ])
            ->recordActions([
                Action::make('unsubscribe')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (Subscriber $record) => $record->isActive())
                    ->action(fn (Subscriber $record) => static::unsubscribe(collect([$record]))),
                Action::make('resubscribe')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('success')
                    ->visible(fn (Subscriber $record) => ! $record->isActive())
                    ->action(fn (Subscriber $record) => $record->update(['unsubscribed_at' => null, 'subscribed_at' => now()])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('syncToBrevo')
                        ->label('Send to Brevo')
                        ->icon(Heroicon::OutlinedArrowUpTray)
                        ->visible(fn () => Brevo::isConfigured())
                        ->action(fn (Collection $records) => static::syncToBrevo($records)),
                    BulkAction::make('unsubscribe')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => static::unsubscribe($records)),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Copies subscribers to the Brevo list.
     *
     * @param  Collection<int, Subscriber>  $subscribers
     */
    public static function syncToBrevo(Collection $subscribers): void
    {
        $brevo = app(Brevo::class);
        $failed = 0;
        $error = null;

        foreach ($subscribers->filter(fn (Subscriber $subscriber) => $subscriber->isActive()) as $subscriber) {
            try {
                $brevo->syncContact($subscriber);
            } catch (Throwable $exception) {
                $failed++;
                $error ??= $exception->getMessage();
            }
        }

        $failed === 0
            ? Notification::make()->title('Subscribers sent to Brevo')->success()->send()
            : Notification::make()->title("{$failed} could not be sent to Brevo")->body($error)->danger()->send();
    }

    /**
     * @param  Collection<int, Subscriber>  $subscribers
     */
    public static function unsubscribe(Collection $subscribers): void
    {
        foreach ($subscribers as $subscriber) {
            $subscriber->unsubscribe();

            if (Brevo::isConfigured()) {
                rescue(fn () => app(Brevo::class)->removeContact($subscriber));
            }
        }

        Notification::make()->title('Unsubscribed')->success()->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSubscribers::route('/'),
        ];
    }
}

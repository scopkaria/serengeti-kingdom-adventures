<?php

namespace App\Filament\Resources\MediaLibraryItems\Tables;

use App\Filament\Resources\MediaLibraryItems\Pages\ListMediaLibraryItems;
use App\Models\MediaLibraryEntry;
use App\Support\MediaPreview;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaLibraryItemsTable
{
    public static function configure(Table $table, string $viewMode = 'grid', bool $bulkSelectMode = false): Table
    {
        $table = $table
            ->defaultSort('created_at', 'desc')
            ->recordAction('edit')
            ->modifyQueryUsing(function (Builder $query, ListMediaLibraryItems $livewire): Builder {
                return static::applyFilters($query, $livewire->mediaType, $livewire->month, $livewire->search);
            });

        return $viewMode === 'list'
            ? static::configureListView($table, $bulkSelectMode)
            : static::configureGridView($table, $bulkSelectMode);
    }

    protected static function applyFilters(Builder $query, ?string $mediaType, ?string $month, string $search): Builder
    {
        $query->when($mediaType, function (Builder $query, string $mediaType): void {
            match ($mediaType) {
                'image', 'video', 'audio' => $query->where('mime_type', 'like', "{$mediaType}/%"),
                'unattached' => $query->where('model_type', MediaLibraryEntry::class),
                default => null,
            };
        });

        $query->when(filled($search), fn (Builder $query) => $query->where('name', 'like', '%'.$search.'%'));

        if ($month) {
            [$year, $monthNumber] = explode('-', $month);

            $query->whereYear('created_at', $year)->whereMonth('created_at', $monthNumber);
        }

        return $query;
    }

    /**
     * @return array<string, string>
     */
    public static function monthOptions(): array
    {
        return Media::query()
            ->orderByDesc('created_at')
            ->pluck('created_at')
            ->filter()
            ->map(fn ($date) => Carbon::parse($date)->format('Y-m'))
            ->unique()
            ->mapWithKeys(fn (string $month) => [$month => Carbon::createFromFormat('Y-m', $month)->format('F Y')])
            ->all();
    }

    protected static function configureGridView(Table $table, bool $bulkSelectMode): Table
    {
        return $table
            ->contentGrid(['sm' => 3, 'md' => 4, 'lg' => 5, 'xl' => 7])
            ->columns([
                Stack::make([
                    ImageColumn::make('preview')
                        ->label('')
                        ->state(fn (Media $record) => MediaPreview::url($record, 'thumb') ?? $record->getUrl())
                        ->extraImgAttributes([
                            'style' => 'position: absolute !important; inset: 0 !important; width: 100% !important; height: 100% !important; margin: 0 !important; object-fit: cover !important;',
                        ])
                        ->extraAttributes([
                            'style' => 'position: relative; aspect-ratio: 1 / 1; width: 100%; overflow: hidden; border: 1px solid rgba(148, 163, 184, 0.4); border-radius: 0.5rem;',
                        ]),
                ]),
            ])
            ->recordActions([
                static::editAction()->extraAttributes(['style' => 'display:none']),
            ])
            ->toolbarActions($bulkSelectMode ? [
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ] : []);
    }

    protected static function configureListView(Table $table, bool $bulkSelectMode): Table
    {
        return $table
            ->columns([
                ImageColumn::make('preview')
                    ->label('')
                    ->state(fn (Media $record) => MediaPreview::url($record, 'thumb') ?? $record->getUrl())
                    ->size(60),
                TextColumn::make('name')
                    ->sortable()
                    ->limit(40),
                TextColumn::make('collection_name')
                    ->label('Collection')
                    ->badge(),
                TextColumn::make('model_type')
                    ->label('Used on')
                    ->formatStateUsing(fn (Media $record) => static::usedOnLabel($record)),
                TextColumn::make('size')
                    ->label('Size')
                    ->formatStateUsing(fn (int $state) => number_format($state / 1024, 0).' KB'),
                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                static::editAction(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions($bulkSelectMode ? [
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ] : []);
    }

    public static function usedOnLabel(Media $record): string
    {
        return $record->model_type === MediaLibraryEntry::class
            ? 'Unattached'
            : class_basename($record->model_type)." #{$record->model_id} ({$record->collection_name})";
    }

    public static function dimensionsLabel(Media $record): ?string
    {
        if (! str_starts_with((string) $record->mime_type, 'image/')) {
            return null;
        }

        $path = $record->getPath();

        if (! is_file($path)) {
            return null;
        }

        $size = @getimagesize($path);

        return $size ? "{$size[0]} × {$size[1]} pixels" : null;
    }

    public static function editAction(): Action
    {
        return Action::make('edit')
            ->label('Edit')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->iconButton()
            ->slideOver()
            ->modalHeading('Attachment details')
            ->modalWidth('sm')
            ->modalSubmitActionLabel('Save changes')
            ->fillForm(fn (Media $record): array => [
                'name' => $record->name,
                'alt_text' => $record->getCustomProperty('alt_text'),
                'caption' => $record->getCustomProperty('caption'),
                'description' => $record->getCustomProperty('description'),
            ])
            ->schema(fn (Media $record): array => [
                Placeholder::make('preview')
                    ->hiddenLabel()
                    ->content(fn () => new HtmlString(MediaPreview::isVideo($record)
                        ? '<video src="'.e($record->getUrl()).'" controls playsinline preload="metadata" poster="'.e((string) MediaPreview::poster($record, 'card')).'" class="max-h-64 w-full rounded-lg bg-black"></video>'
                        : '<img src="'.e($record->hasGeneratedConversion('card') ? $record->getUrl('card') : $record->getUrl()).'" class="max-h-64 w-full rounded-lg object-contain">'
                    )),
                Placeholder::make('file_name')->label('File name')->content($record->file_name),
                Placeholder::make('uploaded_at')->label('Uploaded')->content($record->created_at?->format('F j, Y')),
                Placeholder::make('file_size')->label('File size')->content(number_format($record->size / 1024, 0).' KB'),
                Placeholder::make('dimensions')
                    ->label('Dimensions')
                    ->content(fn () => static::dimensionsLabel($record))
                    ->visible(fn () => filled(static::dimensionsLabel($record))),
                Placeholder::make('used_on')->label('Used on')->content(static::usedOnLabel($record)),
                Placeholder::make('original_image')
                    ->hiddenLabel()
                    ->content(fn () => new HtmlString(
                        '<a href="'.e($record->getUrl()).'" target="_blank" rel="noopener" class="text-sm font-medium text-primary-600 hover:underline">Original image: '.e($record->file_name).'</a>'
                    )),
                TextInput::make('name')
                    ->label('Title')
                    ->required()
                    ->maxLength(255),
                TextInput::make('alt_text')
                    ->label('Alt text')
                    ->maxLength(255)
                    ->helperText('Describes the image for search engines and screen readers.'),
                Textarea::make('caption')
                    ->label('Caption')
                    ->rows(2),
                Textarea::make('description')
                    ->label('Description')
                    ->rows(3),
            ])
            ->action(function (array $data, array $arguments, Media $record): void {
                if ($arguments['delete'] ?? false) {
                    $record->delete();

                    Notification::make()->title('Media deleted')->success()->send();

                    return;
                }

                $record->name = $data['name'];
                $record->setCustomProperty('alt_text', $data['alt_text']);
                $record->setCustomProperty('caption', $data['caption']);
                $record->setCustomProperty('description', $data['description']);
                $record->save();

                Notification::make()->title('Media updated')->success()->send();
            })
            ->extraModalFooterActions(fn (Action $action): array => [
                $action->makeModalSubmitAction('delete', arguments: ['delete' => true])
                    ->label('Delete permanently')
                    ->color('danger')
                    ->requiresConfirmation(),
            ]);
    }
}

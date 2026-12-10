<?php

namespace App\Filament\Resources\MediaLibraryItems\Pages;

use App\Filament\Pages\UploadMedia;
use App\Filament\Resources\MediaLibraryItems\MediaLibraryItemResource;
use App\Filament\Resources\MediaLibraryItems\Tables\MediaLibraryItemsTable;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Livewire\Attributes\Url;

class ListMediaLibraryItems extends ListRecords
{
    protected static string $resource = MediaLibraryItemResource::class;

    #[Url]
    public string $viewMode = 'grid';

    public bool $bulkSelectMode = false;

    public ?string $mediaType = null;

    public ?string $month = null;

    public string $search = '';

    public function table(Table $table): Table
    {
        return MediaLibraryItemsTable::configure($table, $this->viewMode, $this->bulkSelectMode);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getTabsContentComponent(),
                View::make('filament.resources.media-library-items.toolbar'),
                EmbeddedTable::make(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('bulkSelect')
                ->label($this->bulkSelectMode ? 'Cancel' : 'Bulk select')
                ->color('gray')
                ->action(fn () => $this->bulkSelectMode = ! $this->bulkSelectMode),
            Action::make('gridView')
                ->label('Grid view')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->iconButton()
                ->color($this->viewMode === 'grid' ? 'primary' : 'gray')
                ->action(fn () => $this->viewMode = 'grid'),
            Action::make('listView')
                ->label('List view')
                ->icon(Heroicon::OutlinedBars3)
                ->iconButton()
                ->color($this->viewMode === 'list' ? 'primary' : 'gray')
                ->action(fn () => $this->viewMode = 'list'),
            Action::make('addNew')
                ->label('Add New')
                ->icon(Heroicon::OutlinedPlus)
                ->url(fn () => UploadMedia::getUrl()),
        ];
    }
}

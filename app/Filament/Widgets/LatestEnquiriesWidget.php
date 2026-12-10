<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Models\Inquiry;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * The latest trip requests, newest first, one click from the full enquiry.
 */
class LatestEnquiriesWidget extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = -1;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected static ?string $heading = 'Latest enquiries';

    public function table(Table $table): Table
    {
        return $table
            ->query(Inquiry::query()->latest()->limit(6))
            ->paginated(false)
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->description(fn (Inquiry $record): string => (string) $record->email)
                    ->weight('semibold'),
                TextColumn::make('safari_type')
                    ->label('Interested in')
                    ->limit(40)
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'new' => 'warning',
                        'contacted' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => ucfirst((string) $state)),
                TextColumn::make('created_at')
                    ->label('Received')
                    ->since(),
            ])
            ->recordUrl(fn (Inquiry $record): string => InquiryResource::getUrl('edit', ['record' => $record]))
            ->headerActions([
                Action::make('all')
                    ->label('All enquiries')
                    ->link()
                    ->url(InquiryResource::getUrl()),
            ])
            ->emptyStateHeading('No enquiries yet')
            ->emptyStateDescription('Trip requests from the website appear here.');
    }
}

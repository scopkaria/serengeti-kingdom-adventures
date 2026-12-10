<?php

namespace App\Filament\Resources\Promotions;

use App\Filament\Resources\Promotions\Pages\CreatePromotion;
use App\Filament\Resources\Promotions\Pages\EditPromotion;
use App\Filament\Resources\Promotions\Pages\ListPromotions;
use App\Filament\Support\MediaField;
use App\Models\Promotion;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

/**
 * Promotion popups: an offer or featured trip with a photo. The running promotion with the
 * highest priority is shown, to each visitor at most once per chosen number of hours.
 */
class PromotionResource extends Resource
{
    use Translatable;

    protected static ?string $model = Promotion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Promotion Popups';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Popup')
                    ->key('promotion-content')
                    ->description('Written in the language chosen at the top of the page.')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')->label('Name (only shown in the admin)')->required()->maxLength(120)->columnSpanFull(),
                        TextInput::make('eyebrow')->label('Small line above the title')->maxLength(80)->placeholder('Calving season · January to March'),
                        TextInput::make('title')->required()->maxLength(120),
                        Textarea::make('text')->rows(3)->maxLength(400)->columnSpanFull(),
                        TextInput::make('button_text')->maxLength(50)->placeholder('Plan My Safari'),
                        TextInput::make('button_url')->label('Button link')->maxLength(255)->placeholder('/destinations/southern-serengeti')
                            ->helperText('A page of this site (starting with /) opens in the visitor’s language.'),
                    ]),
                Section::make('Photo')
                    ->key('promotion-photo')
                    ->description('Required: a promotion without a photo is never shown. A landscape photo works best.')
                    ->components([
                        MediaField::make('image', 'Popup photo'),
                    ]),
                Section::make('When to show it')
                    ->key('promotion-schedule')
                    ->columns(3)
                    ->components([
                        Toggle::make('is_active')->label('Show this promotion')->columnSpanFull(),
                        DateTimePicker::make('starts_at')->label('From (optional)'),
                        DateTimePicker::make('ends_at')->label('Until (optional)')->after('starts_at'),
                        TextInput::make('priority')->numeric()->default(0)->minValue(0)
                            ->helperText('When several run at once, the highest number is shown.'),
                        TextInput::make('delay_seconds')->label('Open after (seconds)')->numeric()->default(8)->minValue(0)->maxValue(120)->required(),
                        TextInput::make('frequency_hours')->label('Show again after (hours)')->numeric()->default(24)->minValue(1)->maxValue(8760)->required()
                            ->helperText('24 = at most once a day per visitor.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('priority', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')->collection('image')->conversion('thumb')->label(''),
                TextColumn::make('name')->searchable()->description(fn (Promotion $record) => $record->title),
                TextColumn::make('showing')
                    ->label('Now')
                    ->state(fn (Promotion $record) => match (true) {
                        ! $record->is_active => 'Off',
                        ! $record->hasMedia('image') => 'Needs a photo',
                        $record->starts_at?->isFuture() => 'Starts '.$record->starts_at->format('j M'),
                        $record->ends_at?->isPast() => 'Ended',
                        Promotion::current()?->is($record) => 'Showing',
                        default => 'Waiting (lower priority)',
                    })
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Showing' => 'success',
                        'Needs a photo' => 'danger',
                        'Off', 'Ended' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('frequency_hours')->label('Every')->suffix(' h'),
                TextColumn::make('priority')->sortable(),
                ToggleColumn::make('is_active')->label('On'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromotions::route('/'),
            'create' => CreatePromotion::route('/create'),
            'edit' => EditPromotion::route('/{record}/edit'),
        ];
    }
}

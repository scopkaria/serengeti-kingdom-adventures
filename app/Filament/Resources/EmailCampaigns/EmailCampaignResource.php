<?php

namespace App\Filament\Resources\EmailCampaigns;

use App\Filament\Resources\EmailCampaigns\Pages\CreateEmailCampaign;
use App\Filament\Resources\EmailCampaigns\Pages\EditEmailCampaign;
use App\Filament\Resources\EmailCampaigns\Pages\ListEmailCampaigns;
use App\Filament\Support\MediaField;
use App\Models\EmailCampaign;
use App\Support\Locales;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Emails to every subscriber: offers and news written here, and the automatic emails about
 * new blog posts.
 */
class EmailCampaignResource extends Resource
{
    protected static ?string $model = EmailCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Email Campaigns';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'subject';

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?EmailCampaign $record) => $record?->isSent() || $record?->blog_post_id;

        return $schema
            ->columns(1)
            ->components([
                TextEntry::make('blogPostNote')
                    ->hiddenLabel()
                    ->state(fn (?EmailCampaign $record) => "Sent automatically about the blog post “{$record?->blogPost?->title}”, to each subscriber in their own language.")
                    ->visible(fn (?EmailCampaign $record) => (bool) $record?->blog_post_id),
                TextEntry::make('sentNote')
                    ->hiddenLabel()
                    ->state(fn (?EmailCampaign $record) => $record?->status === 'failed'
                        ? "Sending failed: {$record->error}"
                        : 'Sent '.$record?->sent_at?->format('j M Y, H:i').' to '.$record?->recipients_count.' subscribers'.($record?->sent_via === 'brevo' ? ' through Brevo.' : '.'))
                    ->visible(fn (?EmailCampaign $record) => $record?->isSent() || $record?->status === 'failed'),
                Section::make('Email')
                    ->key('campaign-email')
                    ->columns(2)
                    ->disabled($locked)
                    ->components([
                        TextInput::make('subject')->required()->maxLength(150)->columnSpanFull()
                            ->helperText('The subject line people see in their inbox.'),
                        TextInput::make('preheader')->label('Preview text')->maxLength(150)->columnSpanFull()
                            ->helperText('The grey line shown after the subject in most inboxes.'),
                        TextInput::make('heading')->maxLength(150)->columnSpanFull()
                            ->helperText('The large title at the top of the email. Leave empty to use the subject.'),
                        RichEditor::make('body')->label('Message')->required()->columnSpanFull(),
                        TextInput::make('button_text')->maxLength(60)->placeholder('Plan My Safari'),
                        TextInput::make('button_url')->label('Button link')->maxLength(255)->placeholder('/destinations/southern-serengeti')
                            ->helperText('A page of this site (starting with /) opens in each reader’s language.'),
                        Select::make('locale')
                            ->label('Send to')
                            ->options(collect(Locales::all())->map(fn (array $locale) => "Only {$locale['name']}-speaking subscribers")->all())
                            ->placeholder('Every subscriber')
                            ->helperText('The email is sent as written. Write a version per language and send each to that language only, or one for everybody.'),
                    ]),
                Section::make('Photo')
                    ->key('campaign-photo')
                    ->disabled($locked)
                    ->components([
                        MediaField::make('image', 'Email photo'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('subject')->searchable()->wrap(),
                TextColumn::make('kind')
                    ->state(fn (EmailCampaign $record) => $record->blog_post_id ? 'Blog post' : 'Campaign')
                    ->badge()
                    ->color(fn (string $state) => $state === 'Blog post' ? 'info' : 'primary'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => EmailCampaign::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'sent' => 'success',
                        'sending' => 'warning',
                        'failed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('recipients_count')->label('Recipients')->numeric(),
                TextColumn::make('sent_via')->label('Sent by')->formatStateUsing(fn (?string $state) => $state === 'brevo' ? 'Brevo' : 'Website')->toggleable(),
                TextColumn::make('sent_at')->dateTime('j M Y, H:i')->sortable(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailCampaigns::route('/'),
            'create' => CreateEmailCampaign::route('/create'),
            'edit' => EditEmailCampaign::route('/{record}/edit'),
        ];
    }
}

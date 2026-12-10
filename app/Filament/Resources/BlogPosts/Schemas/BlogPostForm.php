<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use App\Filament\Support\FormTabs;
use App\Filament\Support\MediaField;
use App\Filament\Support\SeoSchema;
use App\Models\BlogPost;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BlogPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(FormTabs::make([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('author_name')
                            ->label('Author'),
                        DateTimePicker::make('published_at'),
                        Select::make('topic')
                            ->options(fn () => BlogPost::topics())
                            ->helperText('Used for the topic filter on the blog page.'),
                        TagsInput::make('tags')
                            ->helperText('Shown at the end of the story. Press Enter after each tag.'),
                        Toggle::make('is_published')
                            ->default(true),
                    ]),
                Textarea::make('excerpt')
                    ->maxLength(500)
                    ->rows(2)
                    ->columnSpanFull(),
                MediaField::make('featured_image', 'Featured Image'),
                RichEditor::make('body')
                    ->columnSpanFull(),
                SeoSchema::section()
                    ->columnSpanFull(),
            ]));
    }
}

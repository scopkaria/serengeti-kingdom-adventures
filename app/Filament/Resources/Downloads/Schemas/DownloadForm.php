<?php

namespace App\Filament\Resources\Downloads\Schemas;

use App\Filament\Support\MediaField;
use App\Models\Download;
use App\Support\Locales;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DownloadForm
{
    /**
     * Largest upload, in kilobytes. Bigger videos are linked instead (YouTube, Vimeo,
     * Google Drive, Dropbox), which also keeps the website fast.
     */
    public const MAX_UPLOAD_KB = 100 * 1024;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->key('download-details')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('title')->required()->maxLength(255)->columnSpan(2),
                        Select::make('category')
                            ->options(Download::CATEGORIES)
                            ->default('photos')
                            ->required()
                            ->native(false),
                        Textarea::make('description')
                            ->rows(2)
                            ->maxLength(300)
                            ->columnSpanFull()
                            ->helperText('One or two sentences: what it is and what it is for. Written in the language you are editing.'),
                        TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers appear first.'),
                        Toggle::make('is_published')->label('Show on the Resources page')->default(true)->inline(false),
                    ]),
                Section::make('The file')
                    ->description('Upload the file, or link to it for a large video. Only visitors who subscribe can download it.')
                    ->columnSpanFull()
                    ->components([
                        self::fileUpload(Locales::default())
                            ->label('File (English, or the same for every language)')
                            ->helperText('Logo, photo, PDF, zip, presentation or short video, up to 100 MB. Photos and logos (PNG, JPG, WebP) make their own preview.'),
                        TextInput::make('external_url')
                            ->label('Or a link to the file')
                            ->url()
                            ->maxLength(2048)
                            ->helperText('For videos over 100 MB: a YouTube, Vimeo, Google Drive or Dropbox link. Used only when no file is uploaded.'),
                    ]),
                Section::make('Translated files')
                    ->description('Optional: the same document in another language. Visitors browsing in that language download it instead of the English file.')
                    ->columns(3)
                    ->columnSpanFull()
                    ->collapsible()
                    ->components(collect(Locales::all())
                        ->except(Locales::default())
                        ->map(fn (array $locale, string $code) => self::fileUpload($code)->label($locale['name']))
                        ->values()
                        ->all()),
                MediaField::make('preview', 'Preview image'),
            ]);
    }

    /**
     * A private upload for one language's file.
     */
    protected static function fileUpload(string $locale): SpatieMediaLibraryFileUpload
    {
        $collection = Download::fileCollection($locale);

        return SpatieMediaLibraryFileUpload::make($collection)
            ->collection($collection)
            ->disk('local')
            ->visibility('private')
            ->maxSize(self::MAX_UPLOAD_KB)
            ->downloadable();
    }
}

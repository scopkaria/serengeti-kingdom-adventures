<?php

namespace App\Filament\Support;

use App\Models\MediaLibraryEntry;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * "Media library" in the rich-text toolbar, as in WordPress: choose a photo already in the
 * media library or upload a new one (it is added to the library), give it alt text, and
 * insert it into the text.
 */
class MediaLibraryImageAction
{
    public const NAME = 'mediaLibrary';

    public static function make(): Action
    {
        return Action::make(self::NAME)
            ->label('Insert image from the media library')
            ->modalHeading('Insert an image')
            ->modalDescription('Pick a photo from the media library, or upload a new one: it is saved to the library too.')
            ->modalSubmitActionLabel('Insert image')
            ->modalWidth(Width::TwoExtraLarge)
            ->fillForm(fn (array $arguments): array => ['alt' => $arguments['alt'] ?? null])
            ->schema([
                Select::make('media_id')
                    ->label('Choose from the media library')
                    ->searchable()
                    ->allowHtml()
                    ->native(false)
                    ->options(fn (): array => static::options(Media::query()->where('mime_type', 'like', 'image/%')->latest()->limit(40)->get()))
                    ->getSearchResultsUsing(fn (string $search): array => static::options(
                        Media::query()->where('mime_type', 'like', 'image/%')->where('name', 'like', "%{$search}%")->latest()->limit(40)->get(),
                    ))
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set, Get $get) {
                        if ($state && blank($get('alt'))) {
                            $set('alt', Media::query()->find($state)?->getCustomProperty('alt_text'));
                        }
                    }),
                FileUpload::make('upload')
                    ->label('…or upload a new image')
                    ->image()
                    ->maxSize(10240)
                    ->storeFiles(false),
                TextInput::make('alt')
                    ->label('Alt text')
                    ->helperText('Describe the photo for search engines and screen readers, e.g. “Elephants crossing the Tarangire River”.')
                    ->maxLength(250),
            ])
            ->action(function (array $data, array $arguments, RichEditor $component): void {
                $media = static::resolveMedia($data);

                if (! $media) {
                    return;
                }

                if (filled($data['alt'] ?? null) && blank($media->getCustomProperty('alt_text'))) {
                    $media->setCustomProperty('alt_text', $data['alt'])->save();
                }

                $component->runCommands(
                    [
                        EditorCommand::make('insertContent', arguments: [[
                            'type' => 'image',
                            'attrs' => [
                                'src' => $media->hasGeneratedConversion('hero') ? $media->getUrl('hero') : $media->getUrl(),
                                'alt' => $data['alt'] ?? null,
                                'id' => (string) Str::orderedUuid(),
                            ],
                        ]]),
                    ],
                    editorSelection: $arguments['editorSelection'] ?? null,
                );
            });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function resolveMedia(array $data): ?Media
    {
        $upload = $data['upload'] ?? null;

        if ($upload instanceof TemporaryUploadedFile) {
            return MediaLibraryEntry::singleton()
                ->addMedia($upload->getRealPath())
                ->usingFileName($upload->getClientOriginalName())
                ->usingName(pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME))
                ->toMediaCollection('library', 'public');
        }

        return filled($data['media_id'] ?? null) ? Media::query()->find($data['media_id']) : null;
    }

    /**
     * Options showing a thumbnail next to each file name.
     *
     * @param  iterable<Media>  $media
     * @return array<int, string>
     */
    protected static function options(iterable $media): array
    {
        $options = [];

        foreach ($media as $item) {
            $thumb = $item->hasGeneratedConversion('thumb') ? $item->getUrl('thumb') : $item->getUrl();
            $options[$item->id] = '<span style="display:flex;align-items:center;gap:.6rem"><img src="'.e($thumb).'" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:.35rem;flex-shrink:0">'
                .'<span>'.e($item->name).'</span></span>';
        }

        return $options;
    }
}

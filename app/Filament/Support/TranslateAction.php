<?php

namespace App\Filament\Support;

use App\Support\Locales;
use App\Support\Translation\ContentTranslator;
use App\Support\Translation\TranslationFailed;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class TranslateAction
{
    /**
     * An edit-page button that translates the record's English content into one other
     * language with the Claude API. One language per run keeps each request short enough
     * for shared hosting; the result can then be reviewed and corrected in that language.
     */
    public static function make(): Action
    {
        $languages = collect(Locales::all())
            ->except(Locales::default())
            ->map(fn (array $locale): string => $locale['name'])
            ->all();

        return Action::make('autoTranslate')
            ->label('Translate automatically')
            ->icon(Heroicon::OutlinedLanguage)
            ->color('gray')
            ->modalHeading('Translate from English')
            ->modalDescription('Uses the saved English content. Save your English changes first. Review the result afterwards by switching language at the top of this page.')
            ->modalSubmitActionLabel('Translate')
            ->schema([
                Select::make('locale')
                    ->label('Translate into')
                    ->options($languages)
                    ->default(array_key_first($languages))
                    ->required(),
                Toggle::make('force')
                    ->label('Replace the existing translation')
                    ->helperText('Off: only fields that are still empty in that language are translated.'),
            ])
            ->action(function (array $data, Model $record, EditRecord $livewire): void {
                // Raise a web request's time limit; never add one where there is none (the console).
                if ((int) ini_get('max_execution_time') !== 0) {
                    @set_time_limit(300);
                }

                try {
                    $count = app(ContentTranslator::class)->translateModel($record, $data['locale'], (bool) ($data['force'] ?? false));
                } catch (TranslationFailed $exception) {
                    Notification::make()->title('Translation failed')->body($exception->getMessage())->danger()->persistent()->send();

                    return;
                }

                $language = Locales::all()[$data['locale']]['name'];

                Notification::make()
                    ->title($count > 0 ? "Translated {$count} fields into {$language}" : "Nothing to translate: {$language} is already complete")
                    ->success()
                    ->send();

                // Reload so the form holds the new translations (a later save must not overwrite them).
                $livewire->redirect($livewire::getResource()::getUrl('edit', ['record' => $record]));
            });
    }
}

<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\Subscriber;
use App\Support\PackingList;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

/**
 * The free Mountain Packing Guide (PDF) handed out on the Kilimanjaro packing list page in
 * exchange for a name and email. The page's text lives in App\Support\PackingList.
 */
class ManagePackingList extends Page
{
    protected string $view = 'filament.pages.seo-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowDown;

    protected static string|\UnitEnum|null $navigationGroup = 'Mountains';

    protected static ?string $navigationLabel = 'Packing List';

    protected static ?int $navigationSort = 10;

    protected static ?string $title = 'Kilimanjaro Packing List';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['pdf' => PackingList::pdfPath()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewPage')
                ->label('View the page')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn () => route('packing-list', ['locale' => 'en']), shouldOpenInNewTab: true),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $downloads = Subscriber::query()->where('source', 'packing_list')->count();

        return $schema
            ->components([
                Section::make('Free PDF')
                    ->description("Visitors leave their name and email to receive this PDF by email (with a download link that works for 7 days), and are added to Marketing → Subscribers. {$downloads} people have asked for it so far.")
                    ->components([
                        FileUpload::make('pdf')
                            ->label('Mountain Packing Guide (PDF)')
                            ->disk('local')
                            ->directory('downloads')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(30 * 1024)
                            ->preserveFilenames()
                            ->downloadable()
                            ->helperText('Up to 30 MB. Keep it small (under 10 MB) so it can be attached to the email.'),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $path = $this->form->getState()['pdf'] ?? null;
        $previous = Setting::get(PackingList::PDF_SETTING);

        if ($previous && $previous !== $path) {
            Storage::disk('local')->delete($previous);
        }

        Setting::set(PackingList::PDF_SETTING, $path ?: null);

        Notification::make()->title('Packing list saved')->success()->send();
    }
}

<?php

namespace App\Filament\Pages;

use App\Support\Locales;
use App\Support\Translation\InterfaceStrings;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;

/**
 * Edit the site's fixed interface text (buttons, menus, headings, form labels) in every
 * language. Edits are saved as overrides in the database, on top of the language files.
 */
class ManageInterfaceText extends Page
{
    use WithPagination;

    protected const PER_PAGE = 25;

    protected string $view = 'filament.pages.manage-interface-text';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Translations';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Translations';

    public function getSubheading(): ?string
    {
        return 'The fixed words of the website (menus, buttons, labels) in each language. Page content is translated on each page itself: open it and pick the language at the top right.';
    }

    public string $activeLocale = 'fr';

    public string $search = '';

    /**
     * Unsaved edits on the current page, keyed by md5 of the English text.
     *
     * @var array<string, string>
     */
    public array $edits = [];

    /**
     * @return array<string, string>
     */
    public function getLocales(): array
    {
        return array_map(fn (array $locale) => $locale['name'], Locales::all());
    }

    public function switchLocale(string $locale): void
    {
        abort_unless(array_key_exists($locale, Locales::all()), 404);

        $this->activeLocale = $locale;
        $this->edits = [];
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->edits = [];
        $this->resetPage();
    }

    /**
     * @return array<int, array{id: string, english: string, value: string, default: string, edited: bool}>
     */
    #[Computed]
    public function rows(): array
    {
        $translations = InterfaceStrings::translations($this->activeLocale);
        $overrides = InterfaceStrings::overrides($this->activeLocale);
        $isMainLanguage = $this->activeLocale === Locales::default();

        $rows = [];

        foreach (InterfaceStrings::keys() as $english) {
            $default = $isMainLanguage ? $english : ($translations[$english] ?? '');
            $value = $overrides[$english] ?? $default;

            if ($this->search !== '' && ! str_contains(mb_strtolower($english.' '.$value), mb_strtolower($this->search))) {
                continue;
            }

            $rows[] = ['id' => md5($english), 'english' => $english, 'value' => $value, 'default' => $default, 'edited' => isset($overrides[$english])];
        }

        return $rows;
    }

    /**
     * @return array<int, array{id: string, english: string, value: string, default: string, edited: bool}>
     */
    #[Computed]
    public function pageRows(): array
    {
        $rows = array_slice($this->rows, ($this->getPage() - 1) * static::PER_PAGE, static::PER_PAGE);

        foreach ($rows as $row) {
            $this->edits[$row['id']] ??= $row['value'];
        }

        return $rows;
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil(count($this->rows) / static::PER_PAGE));
    }

    public function save(): void
    {
        $byId = collect($this->rows)->keyBy('id');
        $changes = [];

        foreach ($this->edits as $id => $value) {
            if ($row = $byId->get($id)) {
                $changes[$row['english']] = $value;
            }
        }

        InterfaceStrings::saveOverrides($this->activeLocale, $changes);
        unset($this->rows, $this->pageRows);

        Notification::make()->title('Translations saved ('.$this->getLocales()[$this->activeLocale].')')->success()->send();
    }

    public function restore(string $id): void
    {
        $row = collect($this->rows)->firstWhere('id', $id);

        if ($row) {
            InterfaceStrings::saveOverrides($this->activeLocale, [$row['english'] => null]);
            $this->edits[$id] = $row['default'];
            unset($this->rows, $this->pageRows);
        }
    }
}

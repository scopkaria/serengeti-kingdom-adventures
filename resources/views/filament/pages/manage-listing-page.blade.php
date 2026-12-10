<x-filament-panels::page>
    <div class="mb-6 flex flex-wrap items-center gap-2">
        <span class="text-sm font-medium text-gray-600 dark:text-gray-300">Editing language:</span>
        @foreach ($this->getLocales() as $code => $name)
            <x-filament::button
                size="sm"
                :color="$this->activeLocale === $code ? 'primary' : 'gray'"
                :outlined="$this->activeLocale !== $code"
                wire:click="switchLocale('{{ $code }}')"
            >
                {{ $name }}
            </x-filament::button>
        @endforeach
        @if ($this->activeLocale !== 'en')
            <span class="text-xs text-gray-500">Empty fields show the English text on the site.</span>
        @endif
    </div>

    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6">
            <x-filament::button type="submit">
                Save {{ strtolower($this->getTitle()) }} content
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>

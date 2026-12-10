<x-filament-panels::page>
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-medium text-gray-600 dark:text-gray-300">Page:</span>
            @foreach ($this->getPages() as $pageKey => $label)
                <x-filament::button
                    size="sm"
                    :color="$this->key === $pageKey ? 'primary' : 'gray'"
                    :outlined="$this->key !== $pageKey"
                    wire:click="switchPage('{{ $pageKey }}')"
                >
                    {{ $label }}
                </x-filament::button>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-medium text-gray-600 dark:text-gray-300">Language:</span>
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
        </div>
    </div>

    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6">
            <x-filament::button type="submit">
                Save page SEO
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center gap-2">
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
        </div>

        <p class="text-sm text-gray-500 dark:text-gray-400">
            The fixed text on the website: buttons, menus, headings and form labels. Changes are kept even when the website
            is updated. Use <strong>Restore</strong> to go back to the original wording. Words starting with a colon
            (such as <code>:name</code> or <code>:count</code>) are filled in automatically — keep them in your text.
        </p>

        <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
            <x-filament::input type="search" wire:model.live.debounce.300ms="search" placeholder="Search English or translated text…" />
        </x-filament::input.wrapper>

        <form wire:submit="save" class="space-y-6">
            <div class="divide-y divide-gray-200 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
                @forelse ($this->pageRows as $row)
                    <div wire:key="row-{{ $activeLocale }}-{{ $row['id'] }}" class="grid gap-3 p-4 md:grid-cols-2 md:gap-6">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">English</p>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $row['english'] }}</p>
                        </div>
                        <div>
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">{{ $this->getLocales()[$activeLocale] }}</p>
                                @if ($row['edited'])
                                    <button type="button" wire:click="restore('{{ $row['id'] }}')" class="text-xs font-medium text-primary-600 hover:underline">Restore</button>
                                @endif
                            </div>
                            <textarea
                                wire:model="edits.{{ $row['id'] }}"
                                rows="{{ mb_strlen($row['english']) > 90 ? 4 : 1 }}"
                                class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-white/10 dark:bg-white/5 dark:text-white"
                            ></textarea>
                        </div>
                    </div>
                @empty
                    <p class="p-6 text-sm text-gray-500">No text matches your search.</p>
                @endforelse
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <x-filament::button type="submit">Save this page</x-filament::button>

                <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <x-filament::button size="sm" color="gray" wire:click="previousPage" :disabled="$this->getPage() <= 1">Previous</x-filament::button>
                    <span>Page {{ $this->getPage() }} of {{ $this->lastPage() }} · {{ count($this->rows) }} texts</span>
                    <x-filament::button size="sm" color="gray" wire:click="nextPage" :disabled="$this->getPage() >= $this->lastPage()">Next</x-filament::button>
                </div>
            </div>
        </form>
    </div>
</x-filament-panels::page>

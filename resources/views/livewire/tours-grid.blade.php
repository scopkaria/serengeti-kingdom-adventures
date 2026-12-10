<div>
    @if ($tours->isEmpty())
        <p class="text-ink-700">{{ __('New itineraries are being added soon — get in touch and we\'ll help you plan one.') }}</p>
    @else
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($tours as $tour)
                <x-tour-card :tour="$tour" wire:key="tour-{{ $tour->id }}" />
            @endforeach
        </div>

        @if ($hasMore)
            <div class="mt-12 flex justify-center">
                <button type="button" wire:click="loadMore" wire:loading.attr="disabled" class="btn-solid min-w-[14rem] disabled:cursor-wait disabled:opacity-70">
                    <span wire:loading.remove wire:target="loadMore">{{ __('Load More Itineraries') }}</span>
                    <span wire:loading wire:target="loadMore">{{ __('Loading…') }}</span>
                </button>
            </div>
        @endif
    @endif
</div>

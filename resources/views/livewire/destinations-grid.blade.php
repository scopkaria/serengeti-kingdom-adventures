<div>
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
        @foreach ($destinations as $destination)
            <x-destination-card :destination="$destination" wire:key="destination-{{ $destination->id }}" />
        @endforeach
    </div>

    @if ($hasMore)
        <div class="mt-12 flex justify-center">
            <button type="button" wire:click="loadMore" wire:loading.attr="disabled" class="btn-solid min-w-[14rem] disabled:cursor-wait disabled:opacity-70">
                <span wire:loading.remove wire:target="loadMore">{{ __('Load More Destinations') }}</span>
                <span wire:loading wire:target="loadMore">{{ __('Loading…') }}</span>
            </button>
        </div>
    @endif
</div>

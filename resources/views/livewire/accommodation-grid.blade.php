<div>
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($accommodations as $accommodation)
            <x-accommodation-card :accommodation="$accommodation" wire:key="accommodation-{{ $accommodation->id }}" />
        @endforeach
    </div>

    @if ($hasMore)
        <div class="mt-12 flex justify-center">
            <button type="button" wire:click="loadMore" wire:loading.attr="disabled" class="btn-solid min-w-[14rem] disabled:cursor-wait disabled:opacity-70">
                <span wire:loading.remove wire:target="loadMore">{{ __('Load More Stays') }}</span>
                <span wire:loading wire:target="loadMore">{{ __('Loading…') }}</span>
            </button>
        </div>
    @endif
</div>

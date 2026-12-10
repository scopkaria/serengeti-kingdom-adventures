<x-layout :title="__(':name\'s Safari Wishlist', ['name' => $owner]).' | '.config('app.name')" :noindex="true">
    @include('wishlist.partials.hero', [
        'heading' => __(':name\'s Safari Wishlist', ['name' => $owner]),
        'intro' => __(':name has shared these trips with you. Tap the heart to save any of them to your own wishlist.', ['name' => $owner]),
    ])

    <section class="bg-safari-50 py-14 lg:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($tours->isEmpty())
                <p class="text-center text-ink-700">{{ __('There are no trips in this wishlist yet.') }}</p>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($tours as $tour)
                        <x-tour-card :tour="$tour" />
                    @endforeach
                </div>
            @endif

            <div class="mt-14 text-center">
                <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Plan Your Safari') }}</a>
            </div>
        </div>
    </section>
</x-layout>

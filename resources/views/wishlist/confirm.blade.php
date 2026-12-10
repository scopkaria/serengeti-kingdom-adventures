<x-layout :title="__('Open your wishlist').' | '.config('app.name')" :noindex="true">
    @include('wishlist.partials.hero', [
        'heading' => __('Your Wishlist'),
        'intro' => __('One last step to confirm your email address.'),
    ])

    <section class="bg-safari-50 py-14 lg:py-20">
        <div class="mx-auto max-w-xl px-4 sm:px-6">
            <div class="rounded-sm bg-white p-8 text-center ring-1 ring-safari-100 sm:p-10">
                @if ($isValid)
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-safari-50 text-safari-700">
                        <x-feature-icon name="shield-check" class="h-7 w-7" />
                    </span>
                    <h2 class="mt-5 font-display text-3xl font-normal italic text-ink-900">{{ __('Open your wishlist') }}</h2>
                    <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ __('Press the button to confirm your email address and sign in on this device.') }}</p>
                    <form method="POST" action="{{ route('wishlist.sign-in.complete', ['token' => $token]) }}" class="mt-7">
                        @csrf
                        <button type="submit" class="btn-solid w-full">{{ __('Open My Wishlist') }}</button>
                    </form>
                @else
                    <h2 class="font-display text-3xl font-normal italic text-ink-900">{{ __('This link has expired') }}</h2>
                    <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ __('This link has expired or has already been used. Enter your email address to receive a new one.') }}</p>
                    <a href="{{ route('wishlist.show') }}" class="btn-solid mt-7">{{ __('Get a New Link') }}</a>
                @endif
            </div>
        </div>
    </section>
</x-layout>

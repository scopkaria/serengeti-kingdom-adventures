@php
    $input = 'mt-2 w-full rounded-sm border border-safari-200 bg-white px-4 py-3 text-[15px] text-ink-900 outline-none transition placeholder:text-ink-400 focus:border-safari-500 focus:ring-2 focus:ring-safari-200';
    $label = 'text-sm font-semibold text-ink-900';
    $shareUrl = $traveller?->share_token ? route('wishlist.shared', ['token' => $traveller->share_token]) : null;
@endphp

<x-layout :title="__('Your Wishlist').' | '.config('app.name')" :noindex="true">
    @include('wishlist.partials.hero', [
        'heading' => __('Your Wishlist'),
        'intro' => __('Save your favourite safaris, treks and holidays, share them with your travel companions, and send them to our team when you are ready. We will tailor every detail to you.'),
    ])

    <section class="bg-safari-50 py-14 lg:py-20" data-wishlist-page>
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p class="mb-8 rounded-sm bg-white px-5 py-4 text-[15px] text-ink-900 ring-1 ring-safari-200" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->has('link') || $errors->has('wishlist'))
                <p class="mb-8 rounded-sm bg-red-50 px-5 py-4 text-[15px] text-red-800 ring-1 ring-red-200" role="alert">{{ $errors->first('link') ?: $errors->first('wishlist') }}</p>
            @endif

            @if (! $traveller)
                <div class="mx-auto max-w-xl">
                    @if (session('link_sent'))
                        <div class="rounded-sm bg-white p-8 text-center ring-1 ring-safari-100 sm:p-10">
                            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-safari-50 text-safari-700">
                                <x-feature-icon name="envelope" class="h-7 w-7" />
                            </span>
                            <h2 class="mt-5 font-display text-3xl font-normal italic text-ink-900">{{ __('Check your inbox') }}</h2>
                            <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ __('We have sent a sign-in link to :email. Open it within :minutes minutes to confirm your email address and open your wishlist.', ['email' => session('link_sent'), 'minutes' => \App\Models\TravellerLoginToken::LIFETIME_MINUTES]) }}</p>
                            <p class="mt-4 text-sm text-ink-500">{{ __('No email? Check your spam folder, or try again below.') }}</p>
                        </div>
                    @endif

                    <div class="{{ session('link_sent') ? 'mt-6' : '' }} rounded-sm bg-white p-8 ring-1 ring-safari-100 sm:p-10">
                        <p class="label-caps text-safari-600">{{ __('Sign in with your email') }}</p>
                        <h2 class="mt-3 font-display text-3xl font-normal italic text-ink-900">{{ __('Open your wishlist') }}</h2>
                        <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ __('Enter your name and email address. We will email you a secure link: no password needed. Use the same address next time to see your saved trips on any device.') }}</p>

                        @if ($pendingTour)
                            <p class="mt-5 flex items-start gap-3 rounded-sm bg-safari-50 px-4 py-3 text-sm text-ink-800">
                                <x-feature-icon name="heart" class="mt-0.5 h-5 w-5 flex-shrink-0 text-safari-600" />
                                <span>{{ __(':trip will be saved to your wishlist as soon as you open the link.', ['trip' => $pendingTour->name]) }}</span>
                            </p>
                        @endif

                        <form method="POST" action="{{ route('wishlist.sign-in') }}" class="mt-6 space-y-5">
                            @csrf
                            @if ($pendingTour)
                                <input type="hidden" name="tour_id" value="{{ $pendingTour->id }}">
                            @endif
                            <div class="hidden" aria-hidden="true">
                                <label for="website">Website</label>
                                <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
                            </div>
                            <div>
                                <label for="name" class="{{ $label }}">{{ __('Name') }} <span class="text-safari-600">*</span></label>
                                <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" placeholder="{{ __('Your name') }}" class="{{ $input }} @error('name') border-red-400 @enderror">
                                @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="email" class="{{ $label }}">{{ __('Email address') }} <span class="text-safari-600">*</span></label>
                                <input type="email" name="email" id="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="{{ __('you@example.com') }}" class="{{ $input }} @error('email') border-red-400 @enderror">
                                @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <label class="flex items-start gap-3 text-sm text-ink-700">
                                <input type="checkbox" name="wants_updates" value="1" @checked(old('wants_updates')) class="mt-0.5 h-4 w-4 rounded-sm border-safari-300 text-safari-600 focus:ring-safari-300">
                                <span>{{ __('Email me occasional updates and offers about the trips in my wishlist.') }}</span>
                            </label>
                            <button type="submit" class="btn-solid w-full">{{ __('Email Me a Secure Link') }}</button>
                        </form>

                        <p class="mt-6 flex items-start gap-2 text-xs leading-relaxed text-ink-500">
                            <x-feature-icon name="shield-check" class="h-4 w-4 flex-shrink-0 text-safari-600" />
                            <span>{{ __('Each link works once and expires after :minutes minutes. We never share your email address.', ['minutes' => \App\Models\TravellerLoginToken::LIFETIME_MINUTES]) }} <a href="{{ route('pages.show', 'privacy-policy') }}" class="underline hover:text-safari-700">{{ __('Privacy Policy') }}</a></span>
                        </p>
                    </div>
                </div>
            @else
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="label-caps text-safari-600">{{ __('Signed in as :email', ['email' => $traveller->email]) }}</p>
                        <h2 class="heading-lg mt-3 text-ink-900">{{ __(':name\'s Wishlist', ['name' => $traveller->firstName()]) }}</h2>
                    </div>
                    <form method="POST" action="{{ route('wishlist.sign-out') }}">
                        @csrf
                        <button type="submit" class="text-xs font-semibold uppercase tracking-[0.14em] text-safari-700 hover:text-safari-800">{{ __('Sign out') }}</button>
                    </form>
                </div>

                <div class="mt-10 grid gap-10 lg:grid-cols-12">
                    <div class="lg:col-span-8">
                        @if ($tours->isEmpty())
                            <div class="rounded-sm bg-white p-10 text-center ring-1 ring-safari-100">
                                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-safari-50 text-safari-700">
                                    <x-feature-icon name="heart" class="h-7 w-7" />
                                </span>
                                <h3 class="mt-5 font-display text-2xl font-normal italic text-ink-900">{{ __('Your wishlist is empty') }}</h3>
                                <p class="mx-auto mt-3 max-w-md text-[15px] text-ink-700">{{ __('Tap the heart on any safari, trek or holiday to save it here.') }}</p>
                                <a href="{{ route('tours.index') }}" class="btn-solid mt-6">{{ __('Browse Safari Tours') }}</a>
                            </div>
                        @else
                            <div class="grid gap-6 sm:grid-cols-2">
                                @foreach ($tours as $tour)
                                    <x-tour-card :tour="$tour" />
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <aside class="space-y-6 lg:col-span-4">
                        @if ($tours->isNotEmpty())
                            <div class="rounded-sm bg-espresso-950 p-7 text-white">
                                <p class="label-caps text-safari-300">{{ __('Ready to travel?') }}</p>
                                <h3 class="mt-2 font-display text-2xl font-normal italic">{{ __('Send your wishlist to our team') }}</h3>
                                <p class="mt-3 text-sm leading-relaxed text-white/75">{{ __('We will reply within 24 hours with ideas and prices for the trips you have saved.') }}</p>
                                <form method="POST" action="{{ route('wishlist.quote') }}" class="mt-5 space-y-4">
                                    @csrf
                                    <input type="text" name="preferred_travel_dates" value="{{ old('preferred_travel_dates') }}" maxlength="255" placeholder="{{ __('Travel dates, e.g. July 2027') }}" class="w-full rounded-sm border border-white/20 bg-white/10 px-4 py-3 text-[15px] text-white outline-none placeholder:text-white/50 focus:border-safari-300">
                                    <input type="number" name="traveler_count" value="{{ old('traveler_count') }}" min="1" max="100" placeholder="{{ __('Number of travellers') }}" class="w-full rounded-sm border border-white/20 bg-white/10 px-4 py-3 text-[15px] text-white outline-none placeholder:text-white/50 focus:border-safari-300">
                                    <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="50" placeholder="{{ __('Phone / WhatsApp (optional)') }}" class="w-full rounded-sm border border-white/20 bg-white/10 px-4 py-3 text-[15px] text-white outline-none placeholder:text-white/50 focus:border-safari-300">
                                    <textarea name="message" rows="3" maxlength="5000" placeholder="{{ __('Anything else we should know?') }}" class="w-full rounded-sm border border-white/20 bg-white/10 px-4 py-3 text-[15px] text-white outline-none placeholder:text-white/50 focus:border-safari-300">{{ old('message') }}</textarea>
                                    <button type="submit" class="btn-solid w-full">{{ __('Request a Quote') }}</button>
                                </form>
                            </div>

                            <div class="rounded-sm bg-white p-7 ring-1 ring-safari-100" x-data="{ copied: false }">
                                <p class="label-caps text-safari-600">{{ __('Share your wishlist') }}</p>
                                <p class="mt-3 text-sm leading-relaxed text-ink-700">{{ __('Create a private link so your travel companions can see the trips you have saved. They cannot change anything.') }}</p>
                                @if ($shareUrl)
                                    <input type="text" readonly value="{{ $shareUrl }}" aria-label="{{ __('Share link') }}" class="{{ $input }} text-sm" x-ref="link" @focus="$el.select()">
                                    <div class="mt-3 flex flex-wrap gap-3">
                                        <button type="button" class="btn-solid px-5 py-2.5 text-xs" @click="navigator.clipboard.writeText($refs.link.value).then(() => copied = true)">
                                            <span x-show="! copied">{{ __('Copy link') }}</span>
                                            <span x-show="copied" x-cloak>{{ __('Copied!') }}</span>
                                        </button>
                                        <form method="POST" action="{{ route('wishlist.share.destroy') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-sm px-3 py-2.5 text-xs font-semibold uppercase tracking-[0.12em] text-safari-700 hover:text-safari-800">{{ __('Stop sharing') }}</button>
                                        </form>
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('wishlist.share') }}" class="mt-4">
                                        @csrf
                                        <button type="submit" class="btn-outline w-full">{{ __('Create Share Link') }}</button>
                                    </form>
                                @endif
                            </div>
                        @endif

                        <div class="rounded-sm bg-white p-7 ring-1 ring-safari-100">
                            <p class="label-caps text-safari-600">{{ __('Your details') }}</p>
                            <form method="POST" action="{{ route('wishlist.preferences') }}" class="mt-4" x-data>
                                @csrf
                                <label class="flex items-start gap-3 text-sm text-ink-700">
                                    <input type="hidden" name="wants_updates" value="0">
                                    <input type="checkbox" name="wants_updates" value="1" @checked($traveller->wants_updates) @change="$el.form.submit()" class="mt-0.5 h-4 w-4 rounded-sm border-safari-300 text-safari-600 focus:ring-safari-300">
                                    <span>{{ __('Email me occasional updates and offers about the trips in my wishlist.') }}</span>
                                </label>
                                <noscript><button type="submit" class="mt-3 text-xs font-semibold uppercase text-safari-700">{{ __('Save') }}</button></noscript>
                            </form>
                            <form method="POST" action="{{ route('wishlist.destroy') }}" class="mt-6 border-t border-safari-100 pt-5" onsubmit="return confirm(@js(__('Delete your wishlist and your details? This cannot be undone.')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold uppercase tracking-[0.12em] text-red-700 hover:text-red-800">{{ __('Delete my wishlist and details') }}</button>
                            </form>
                        </div>
                    </aside>
                </div>
            @endif
        </div>
    </section>
</x-layout>

<x-layout :title="__('Newsletter').' | '.config('app.name')" :noindex="true">
    <section class="bg-safari-50 py-20 lg:py-28">
        <div class="mx-auto max-w-xl px-4 sm:px-6">
            <div class="rounded-sm bg-white p-8 text-center ring-1 ring-safari-100 sm:p-10">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-safari-50 text-safari-700">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-7 w-7" aria-hidden="true"><path d="M3 4a2 2 0 00-2 2v1.161l8.441 4.221a1.25 1.25 0 001.118 0L19 7.162V6a2 2 0 00-2-2H3z" /><path d="M19 8.839l-7.77 3.885a2.75 2.75 0 01-2.46 0L1 8.839V14a2 2 0 002 2h14a2 2 0 002-2V8.839z" /></svg>
                </span>

                @if ($done)
                    <h1 class="mt-5 font-display text-3xl font-normal italic text-ink-900">{{ __('You have been unsubscribed') }}</h1>
                    <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ __('We will not send any more newsletters to :email. We are sorry to see you go, and you are always welcome back.', ['email' => $subscriber->email]) }}</p>
                    <a href="{{ route('home') }}" class="btn-solid mt-7">{{ __('Back to the website') }}</a>
                @else
                    <h1 class="mt-5 font-display text-3xl font-normal italic text-ink-900">{{ __('Unsubscribe from our newsletter?') }}</h1>
                    <p class="mt-4 text-[15px] leading-relaxed text-ink-700">{{ __(':email will no longer receive our stories, new journeys and offers.', ['email' => $subscriber->email]) }}</p>
                    <form method="POST" action="{{ request()->fullUrl() }}" class="mt-7">
                        <button type="submit" class="btn-solid w-full">{{ __('Unsubscribe') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </section>
</x-layout>

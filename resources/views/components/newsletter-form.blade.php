@props(['source' => 'popup', 'tone' => 'light'])

@php
    $dark = $tone === 'dark';
    $input = $dark
        ? 'w-full rounded-sm border border-white/15 bg-white/5 px-4 py-3 text-[15px] text-white placeholder:text-safari-300/70 focus:border-safari-400 focus:outline-none focus:ring-1 focus:ring-safari-400'
        : 'w-full rounded-sm border border-safari-200 bg-white px-4 py-3 text-[15px] text-ink-900 placeholder:text-ink-500 focus:border-safari-500 focus:outline-none focus:ring-1 focus:ring-safari-500';
@endphp

{{-- Sends to NewsletterController@subscribe; resources/js/newsletter.js submits it without leaving the page. --}}
<form method="POST" action="{{ route('newsletter.subscribe') }}" data-newsletter-form data-error-message="{{ __('Something went wrong. Please try again.') }}" {{ $attributes->class(['relative']) }}>
    <input type="hidden" name="source" value="{{ $source }}">
    {{-- Left empty by people; robots fill it in. --}}
    <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    </div>

    <div data-newsletter-fields @class(['grid gap-3', 'sm:grid-cols-[1fr_1.3fr_auto]' => $source === 'footer'])>
        <label class="sr-only" for="newsletter-name-{{ $source }}">{{ __('Your name') }}</label>
        <input type="text" name="name" id="newsletter-name-{{ $source }}" placeholder="{{ __('Your name') }}" autocomplete="name" maxlength="100" class="{{ $input }}">
        <label class="sr-only" for="newsletter-email-{{ $source }}">{{ __('Email address') }}</label>
        <input type="email" name="email" id="newsletter-email-{{ $source }}" placeholder="{{ __('Email address') }}" autocomplete="email" required maxlength="255" class="{{ $input }}">
        <button type="submit" class="btn-solid py-3.5">{{ __('Subscribe') }}</button>
    </div>

    <p data-newsletter-message role="status" aria-live="polite" @class(['mt-3 hidden text-sm', 'text-safari-200' => $dark, 'text-ink-700' => ! $dark])></p>

    <p @class(['mt-3 text-xs', 'text-safari-300' => $dark, 'text-ink-500' => ! $dark])>
        {{ __('No spam. Unsubscribe at any time.') }}
        <a href="{{ route('pages.show', 'privacy-policy') }}" class="underline underline-offset-2">{{ __('Privacy Policy') }}</a>
    </p>
</form>

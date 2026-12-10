@php
    $email = \App\Models\Setting::get('contact_email', 'info@serengetikingdomadventures.com');
@endphp

<div class="rounded-2xl bg-espresso-950 p-6 text-white shadow-lg" data-seo-ignore>
    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Need Help?') }}</p>
    <p class="mt-2 font-display text-xl font-semibold leading-snug">{{ __('Talk to our safari team') }}</p>
    <p class="mt-2 text-sm leading-relaxed text-white/75">{{ __('Can’t find what you’re looking for? Our Tanzania-based specialists are happy to answer any question.') }}</p>
    <div class="mt-5 space-y-3 text-sm">
        @foreach (\App\Support\ContactNumbers::all() as $number)
            <a href="{{ $number['tel'] }}" class="flex items-start gap-3 text-white/90 hover:text-white">
                <x-flag :code="$number['flag']" class="mt-0.5" />
                <span>
                    <span class="block {{ $loop->first ? 'font-semibold text-white' : '' }}">{{ $number['number'] }}</span>
                    <span class="block text-xs text-white/60">{{ $number['caption'] }}</span>
                </span>
            </a>
        @endforeach
        <a href="mailto:{{ $email }}" class="flex items-center gap-3 text-white/90 hover:text-white">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 flex-shrink-0 text-safari-300"><path d="M3 4a2 2 0 00-2 2v1.161l8.441 4.221a1.25 1.25 0 001.118 0L19 7.162V6a2 2 0 00-2-2H3z" /><path d="M19 8.839l-7.77 3.885a2.75 2.75 0 01-2.46 0L1 8.839V14a2 2 0 002 2h14a2 2 0 002-2V8.839z" /></svg>
            <span class="min-w-0">{!! str_replace('@', '@<wbr>', e($email)) !!}</span>
        </a>
    </div>
    <div class="mt-5 grid gap-2">
        <a href="{{ \App\Support\ContactNumbers::whatsappUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-sm bg-[#25D366] px-5 py-3 text-xs font-semibold uppercase tracking-[0.12em] text-white">{{ __('Chat on WhatsApp') }}</a>
        @if ($showPlanButton ?? true)
            <a href="{{ route('plan-safari') }}" class="btn-outline-light">{{ __('Plan Your Safari') }}</a>
        @endif
    </div>
</div>

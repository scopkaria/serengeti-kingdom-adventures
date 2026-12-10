<x-email-layout
    :title="__('Your Serengeti Kingdom Adventures wishlist')"
    :hero-image="$heroImage"
    :heading="__('Hello :name,', ['name' => $name])"
    :button-text="__('Open My Wishlist')"
    :button-url="$url"
>
    <p style="margin:0 0 16px;">{{ __('Your wishlist is ready. Click the button below to confirm your email address and open your wishlist.') }}</p>

    <x-slot:after>
        <p style="margin:0 0 10px;">{{ __('Or copy and paste this link into your browser:') }}</p>
        <p style="margin:0 0 20px;font-size:13px;word-break:break-all;"><a href="{{ $url }}" style="color:#a5522a;">{{ $url }}</a></p>
        <p style="margin:0;font-size:13px;">{{ __('For your security, this link works once and expires in :minutes minutes. If you did not ask for it, you can safely ignore this email.', ['minutes' => $lifetimeMinutes]) }}</p>
    </x-slot:after>
</x-email-layout>

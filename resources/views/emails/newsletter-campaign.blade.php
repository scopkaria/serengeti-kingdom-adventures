<x-email-layout
    :title="$content['subject']"
    :preheader="$content['preheader']"
    :hero-image="$content['image']"
    :heading="$content['heading']"
    :button-text="$content['button_text']"
    :button-url="$content['button_url']"
    :unsubscribe-url="$unsubscribeUrl"
    :reason="__('You are receiving this because you subscribed on serengetikingdomadventures.com.')"
>
    {!! $content['body'] !!}
</x-email-layout>

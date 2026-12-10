<x-email-layout
    :title="__('Welcome to Serengeti Kingdom Adventures')"
    :preheader="__('Stories from the bush, new journeys and offers, a few times a month.')"
    :hero-image="$heroImage"
    :heading="$subscriber->firstName() ? __('Karibu, :name!', ['name' => $subscriber->firstName()]) : __('Karibu!')"
    :button-text="__('Explore Our Journeys')"
    :button-url="route('tours.index', ['locale' => $locale])"
    :unsubscribe-url="$subscriber->unsubscribeUrl()"
    :reason="__('You are receiving this because you subscribed on serengetikingdomadventures.com.')"
>
    <p style="margin:0 0 16px;">{{ __('Thank you for joining us. “Karibu” means welcome in Swahili, and we are glad to have you.') }}</p>
    <p style="margin:0 0 16px;">{{ __('A few times a month we will send you new stories from our blog, journeys we have just designed and seasonal offers, such as the best camps for the calving season in the Southern Serengeti.') }}</p>
    <p style="margin:0 0 16px;">{{ __('When you are ready to plan, simply reply to any of our emails.') }}</p>
</x-email-layout>

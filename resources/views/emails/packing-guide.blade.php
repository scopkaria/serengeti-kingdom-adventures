<x-email-layout
    :title="__('Your Mountain Packing Guide')"
    :preheader="__('Every item you need, explained – from the rainforest gate to the roof of Africa.')"
    :hero-image="$heroImage"
    :heading="__('Your packing guide, :name', ['name' => $subscriber->firstName() ?? ''])"
    :button-text="$downloadUrl ? __('Download the PDF') : __('Read the packing list')"
    :button-url="$downloadUrl ?: route('packing-list', ['locale' => $locale])"
    :unsubscribe-url="$subscriber->unsubscribeUrl()"
    :reason="__('You are receiving this because you asked for our packing guide on serengetikingdomadventures.com.')"
>
    <p style="margin:0 0 16px;">{{ __('Thank you for downloading the Serengeti Kingdom Adventures Mountain Packing Guide. It is the list we give every climber, with each item explained: what it is for, how many to bring, and whether it rides in your day pack or in the duffel your porter carries.') }}</p>
    <p style="margin:0 0 16px;">{{ __('It covers Kilimanjaro, Mount Meru, Ol Doinyo Lengai and Mount Hanang, with the summit-night outfit, what you can hire in Arusha and a printable checklist at the back.') }}</p>
    @if ($downloadUrl)
        <p style="margin:0 0 16px;">{{ __('The PDF is attached to this email. The download button works for :days days.', ['days' => \App\Http\Controllers\PackingListController::LINK_LIFETIME_DAYS]) }}</p>
    @endif
    <p style="margin:0 0 16px;">{{ __('Questions about your kit, or gear to hire? Simply reply to this email – our mountain team would much rather answer a question now than have you cold on the mountain.') }}</p>

    <x-slot:after>
        <p style="margin:0;">{{ __('We will also send you a few emails a month with new journeys and offers. You can unsubscribe at any time.') }}</p>
    </x-slot:after>
</x-email-layout>

@php
    use App\Filament\Pages\ManageAccommodationPage;
@endphp

<x-layout
    :title="ManageAccommodationPage::copy('accommodation_seo_title')"
    :description="ManageAccommodationPage::copy('accommodation_seo_description')"
    :image="$heroImage ?: null"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => 'Home', 'url' => route('home')],
        ['name' => 'Accommodation', 'url' => route('accommodation.index')],
    ])])"
>
    <x-page-hero :page="ManageAccommodationPage::class" prefix="accommodation" :image="$heroImage" :crumb="__('Accommodation')" />

    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <livewire:accommodation-grid />
    </section>

    <x-page-about :page="ManageAccommodationPage::class" prefix="accommodation" />

    <x-cta-banner :title="__('Looking for Something Specific?')">
        {{ __('Tell us your travel style and we\'ll match you with the right camps and lodges.') }}
    </x-cta-banner>
</x-layout>

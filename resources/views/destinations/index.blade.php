@php
    use App\Filament\Pages\ManageDestinationsPage;
@endphp

<x-layout
    :title="ManageDestinationsPage::copy('destinations_seo_title')"
    :description="ManageDestinationsPage::copy('destinations_seo_description')"
    :image="$heroImage ?: null"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => 'Home', 'url' => route('home')],
        ['name' => 'Destinations', 'url' => route('destinations.index')],
    ])])"
>
    <x-page-hero :page="ManageDestinationsPage::class" prefix="destinations" :image="$heroImage" :crumb="__('Destinations')" />

    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <livewire:destinations-grid />
    </section>

    <x-page-about :page="ManageDestinationsPage::class" prefix="destinations" />

    <x-cta-banner :title="__('Not Sure Where to Start?')">
        {{ __('Tell us what draws you to Africa and we\'ll recommend the destinations that fit.') }}
    </x-cta-banner>
</x-layout>

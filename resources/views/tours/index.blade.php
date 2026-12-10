@php
    use App\Filament\Pages\ManageToursPages;

    $prefix = "tours_{$type}";
    [$crumb, $route] = [
        'safari' => [__('Safari Tours'), 'tours.index'],
        'trekking' => [__('Kilimanjaro Trekking'), 'trekking.index'],
        'zanzibar' => [__('Zanzibar Holidays'), 'zanzibar.index'],
    ][$type];
@endphp

<x-layout
    :title="ManageToursPages::copy($prefix.'_seo_title')"
    :description="ManageToursPages::copy($prefix.'_seo_description')"
    :image="$heroImage ?: null"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => 'Home', 'url' => route('home')],
        ['name' => $crumb, 'url' => route($route)],
    ])])"
>
    <x-page-hero :page="ManageToursPages::class" :prefix="$prefix" :image="$heroImage" :crumb="$crumb">
        <a href="#itineraries" class="btn-solid">{{ __('View Itineraries') }}</a>
        <a href="{{ route('plan-safari') }}" class="btn-outline-light">{{ __('Tailor My Trip') }}</a>
    </x-page-hero>

    <section id="itineraries" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-16 sm:px-6 lg:px-8">
        <livewire:tours-grid :types="$types" :key="'tours-grid-'.$type" />
    </section>

    <x-page-about :page="ManageToursPages::class" :prefix="$prefix" />

    <x-cta-banner :title="__('Care for a More Tailored Approach?')">
        {{ __('Every itinerary can be adjusted — pace, lodges, and destinations tailored entirely around you.') }}
    </x-cta-banner>
</x-layout>

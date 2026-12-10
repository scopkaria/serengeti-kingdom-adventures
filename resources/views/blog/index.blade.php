@php
    use App\Filament\Pages\ManageBlogPage;

    $featuredMedia = $featured?->getFirstMedia('featured_image');
@endphp

<x-layout
    :title="ManageBlogPage::copy('blog_seo_title')"
    :description="ManageBlogPage::copy('blog_seo_description')"
    :canonical="route('blog.index')"
    :image="$featuredMedia?->getUrl('hero')"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => __('Home'), 'url' => route('home')],
        ['name' => __('Blog'), 'url' => route('blog.index')],
    ])])"
>
    {{-- Masthead --}}
    <section class="relative isolate overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-40">
        @endif
        <div class="absolute inset-0 bg-gradient-to-b from-espresso-950/60 via-espresso-950/70 to-espresso-950"></div>

        <div class="relative mx-auto max-w-5xl px-4 pb-20 pt-24 text-center sm:px-6 lg:pb-24 lg:pt-28">
            <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/50">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                <span class="mx-2">/</span>
                <span class="text-safari-300">{{ __('Blog') }}</span>
            </nav>
            <p class="journal-kicker mt-8 justify-center text-safari-300">{{ ManageBlogPage::copy('blog_hero_eyebrow') }}</p>
            <h1 class="mt-5 font-display text-5xl font-light italic leading-[1.02] text-white sm:text-6xl lg:text-7xl">{{ ManageBlogPage::copy('blog_hero_heading') }}</h1>
            <p class="mx-auto mt-7 max-w-2xl text-[17px] leading-relaxed text-white/75">{{ ManageBlogPage::copy('blog_hero_text') }}</p>
            <p class="mt-8 text-[11px] font-semibold uppercase tracking-[0.24em] text-white/45">
                {{ trans_choice('{1} :count story|[2,*] :count stories', $storyCount, ['count' => $storyCount]) }}
            </p>
        </div>
    </section>

    {{-- Filters and stories (resources/views/livewire/blog-grid.blade.php) --}}
    <section class="bg-safari-50 py-16 lg:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <livewire:blog-grid />
        </div>
    </section>

    <x-page-about :page="ManageBlogPage::class" prefix="blog" />

    <x-cta-banner :title="__('Inspired to Start Planning?')">
        {{ __('Turn these stories into your own itinerary — our team is ready to help.') }}
    </x-cta-banner>
</x-layout>

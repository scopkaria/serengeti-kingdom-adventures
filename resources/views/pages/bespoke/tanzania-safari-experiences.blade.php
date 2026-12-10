@php
    $experiences = [
        ['title' => __('Great Migration Safari'), 'tourId' => 25, 'slot' => 'experience_migration', 'tagline' => __('Witness nature in motion, without the crowds.'), 'text' => __('Track the Great Migration across the Serengeti with expert guides, positioning you in the right place at the right time — whether it\'s dramatic river crossings or vast plains filled with life.')],
        ['title' => __('Hot Air Balloon Safari'), 'tourId' => 22, 'slot' => 'experience_balloon', 'tagline' => __('A silent ascent over untamed wilderness.'), 'text' => __('Drift above the Serengeti at sunrise, watching wildlife move beneath you as golden light transforms the landscape — followed by a champagne bush breakfast in the wild.')],
        ['title' => __('Cultural Encounters'), 'tourId' => 28, 'slot' => 'experience_cultural', 'tagline' => __('Connect with Tanzania beyond the wildlife.'), 'text' => __('Meet the Maasai, Hadzabe, and Datoga communities through respectful, curated experiences that offer genuine insight into traditions, stories, and daily life.')],
        ['title' => __('Private Game Drives'), 'tourId' => 21, 'slot' => 'experience_game_drives', 'tagline' => __('Safari on your terms.'), 'text' => __('Enjoy exclusive-use vehicles and expert guides, allowing you to move at your own pace — whether tracking predators or lingering at a quiet sighting.')],
        ['title' => __('Walking Safaris'), 'tourId' => 19, 'slot' => 'experience_walking', 'tagline' => __('Step into the rhythm of the wild.'), 'text' => __('Explore on foot with professional guides, learning to read tracks, scents, and subtle movements that are invisible from a vehicle.')],
        ['title' => __('Night Game Drives'), 'tourId' => 23, 'slot' => 'experience_night', 'tagline' => __('When the wilderness reveals a different world.'), 'text' => __('Venture out after dark to witness elusive nocturnal wildlife — from leopards on the move to rare species seldom seen during the day.')],
        ['title' => __('Luxury Fly-In Safaris'), 'tourId' => 9, 'slot' => 'experience_fly_in', 'tagline' => __('Maximize time, minimize distance.'), 'text' => __('Travel between remote camps by light aircraft, unlocking access to Tanzania\'s most secluded and untouched landscapes.')],
        ['title' => __('Photographic Safaris'), 'tourId' => 20, 'slot' => 'experience_photo', 'tagline' => __('Designed for those who see differently.'), 'text' => __('Guided by photography experts, with customized vehicles and positioning to capture Tanzania\'s wildlife in its most compelling light.')],
    ];
    $tours = \App\Models\Tour::whereIn('id', array_column($experiences, 'tourId'))->get()->keyBy('id');
    $heroImage = \App\Support\SiteImages::url('experiences_hero', 'hero', $tours->get(25)?->getFirstMediaUrl('featured_image', 'hero'));
@endphp

<section class="relative isolate flex min-h-[70vh] items-end overflow-hidden bg-espresso-950">
    @if ($heroImage)
        <img src="{{ $heroImage }}" alt="{{ __('Tanzania safari experience') }}" class="absolute inset-0 h-full w-full object-cover">
    @endif
    <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/40 to-espresso-950/10"></div>

    <div class="relative mx-auto w-full max-w-4xl px-4 pb-20 pt-32 text-center sm:px-6 lg:px-8">
        <p class="eyebrow justify-center text-safari-300">{{ __('Curated Experiences') }}</p>
        <h1 class="mt-5 font-display text-4xl font-semibold leading-[1.1] text-white sm:text-5xl lg:text-6xl">
            {{ __('Extraordinary Tanzania Safari Experiences') }}
        </h1>
        <p class="mx-auto mt-6 max-w-2xl text-lg text-white/85">
            {{ __('Not all safaris are created equal. From sunrise balloon flights over the Serengeti to private encounters with ancient cultures, each experience is carefully designed to immerse you in Tanzania beyond the expected.') }}
        </p>
        <div class="mt-9 flex flex-wrap justify-center gap-4">
            <a href="{{ route('plan-safari') }}" class="btn-solid">{{ __('Start Planning Your Safari') }}</a>
            <a href="{{ route('tours.index') }}" class="btn-outline-light">{{ __('View All Tours') }}</a>
        </div>
    </div>
</section>

@include('pages.partials.bespoke-lead')

<section class="bg-white py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($experiences as $exp)
                @php
                    $tour = $tours->get($exp['tourId']);
                    $image = \App\Support\SiteImages::url($exp['slot'], 'card', $tour?->getFirstMediaUrl('featured_image', 'card'));
                    $alt = \App\Support\SiteImages::media($exp['slot'])
                        ? \App\Support\SiteImages::alt($exp['slot'], $exp['title'])
                        : ($tour ? \App\Support\Seo::altText($tour->getFirstMedia('featured_image'), $exp['title']) : $exp['title']);
                @endphp
                <div class="group overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-safari-100 transition hover:shadow-lg">
                    <div class="aspect-[4/3] overflow-hidden bg-safari-100">
                        @if ($image)
                            <img src="{{ $image }}" alt="{{ $alt }}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                        @endif
                    </div>
                    <div class="p-6">
                        <h3 class="font-display text-lg font-semibold text-ink-900">{{ $exp['title'] }}</h3>
                        <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-safari-600">{{ $exp['tagline'] }}</p>
                        <p class="mt-3 text-sm leading-relaxed text-ink-700">{{ $exp['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<x-cta-banner :title="__('Craft Your Journey, Your Way')" :button-text="__('Start Planning Your Safari')">
    {{ __('Every experience can be tailored, combined, and refined to match your pace, interests, and expectations. Speak to our safari specialists to begin designing a journey that is entirely your own.') }}
</x-cta-banner>

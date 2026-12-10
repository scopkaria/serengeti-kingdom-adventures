@php
    $heroImage = \App\Support\SiteImages::url('plan_safari_hero') ?? \App\Models\Tour::query()
        ->where('is_published', true)
        ->whereHas('media', fn ($query) => $query->where('collection_name', 'featured_image'))
        ->orderByDesc('is_featured')
        ->orderBy('id')
        ->first()
        ?->getFirstMediaUrl('featured_image', 'hero');

    $tripTypes = [__('Wildlife Safari'), __('Great Migration'), __('Kilimanjaro Climb'), __('Zanzibar Beach'), __('Safari & Beach'), __('Honeymoon'), __('Family Safari'), __('Cultural Experiences')];
    $selectedTypes = array_values(array_filter(array_map('trim', explode(',', (string) old('safari_type', request('experience'))))));
    $selectedAddOns = array_map('strval', (array) old('add_ons', (array) request('add_ons', [])));
    // Priced add-ons, for the estimate (those on request are listed but not added).
    $addOnPrices = $addOns->filter->hasPrice()->mapWithKeys(fn ($addOn) => [(string) $addOn->id => ['name' => $addOn->name, 'price' => (float) $addOn->price_from, 'range' => (float) $addOn->price_to > (float) $addOn->price_from]]);
    $messageDefault = request('culture') ? __('I would like to meet the :people on my safari.', ['people' => (string) request('culture')]) : '';
    $selectedTour = old('tour_id', request('tour_id'));
    $selectedRide = old('bike_ride_id', request('bike_ride_id'));
    $wantsBikeRide = (bool) old('wants_bike_ride', request()->boolean('bike') || filled($selectedRide));
    // Starting price per person of each package, for the estimate.
    $tourPrices = $tours->filter(fn ($tour) => $tour->price_from > 0)->mapWithKeys(fn ($tour) => [$tour->id => (float) $tour->price_from]);

    $input = 'mt-2 w-full rounded-xl border border-safari-200 bg-white px-4 py-3 text-[15px] text-ink-900 shadow-sm outline-none transition placeholder:text-ink-400 focus:border-safari-500 focus:ring-2 focus:ring-safari-200';
    $label = 'text-sm font-semibold text-ink-900';
@endphp

<x-layout
    :title="\App\Support\Seo\StaticPages::title('plan_safari')"
    :description="\App\Support\Seo\StaticPages::description('plan_safari')"
    :jsonLd="view('components.json-ld', ['data' => \App\Support\Seo::breadcrumbs([
        ['name' => 'Home', 'url' => route('home')],
        ['name' => 'Plan Your Safari', 'url' => route('plan-safari')],
    ])])"
>
    {{-- Hero --}}
    <section class="relative isolate flex min-h-[50vh] items-end overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="{{ __('Plan your Tanzania safari') }}" class="absolute inset-0 h-full w-full object-cover">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/60 to-espresso-950/20"></div>
        <div class="relative mx-auto w-full max-w-7xl px-4 pb-16 pt-24 sm:px-6 lg:px-8">
            <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                <span class="mx-2">/</span>
                <span class="text-safari-300">{{ __('Plan Your Safari') }}</span>
            </nav>
            <p class="mt-6 text-xs font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Tailor-Made Journeys') }}</p>
            <h1 class="mt-3 max-w-3xl font-display text-4xl font-semibold leading-[1.05] text-white sm:text-5xl lg:text-6xl">{{ __('Plan Your Safari') }}</h1>
            <div class="mt-5 h-px w-16 bg-safari-400"></div>
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/85">
                {{ __('Tell us a little about your dream trip and our team will typically respond within 24 hours with a tailor-made itinerary and quote, with no obligation to book.') }}
            </p>
            <ul class="mt-7 flex flex-wrap gap-3 text-xs font-semibold uppercase tracking-[0.14em] text-white/85">
                @foreach ([__('Private & tailor-made'), __('Tanzania-based team'), __('Local Tanzanian guides')] as $point)
                    <li class="flex items-center gap-2 rounded-sm bg-white/10 px-4 py-2 ring-1 ring-white/15">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 text-safari-300"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>
                        {{ $point }}
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
        <div class="grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-8">
                @if (session('status'))
                    <div class="mb-8 flex gap-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-safari-300 sm:p-8" role="status">
                        <span class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-safari-600 text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-6 w-6"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>
                        </span>
                        <div>
                            <p class="font-display text-2xl font-semibold text-ink-900">{{ __('Thank you, your request is on its way') }}</p>
                            <p class="mt-2 text-ink-700">{{ session('status') }}</p>
                        </div>
                    </div>
                @endif

                <p class="mb-10 text-[17px] leading-relaxed text-ink-700">
                    {!! __('Plan your Tanzania safari in three short steps below. Not sure where to start? Browse our :tours or read our :guide first.', [
                        'tours' => '<a href="'.e(route('tours.index')).'" class="font-semibold text-safari-700 underline underline-offset-2 hover:text-safari-800">'.e(__('safari tours')).'</a>',
                        'guide' => '<a href="'.e(route('pages.show', 'practical-information')).'" class="font-semibold text-safari-700 underline underline-offset-2 hover:text-safari-800">'.e(__('practical information')).'</a>',
                    ]) !!}
                </p>

                <form
                    method="POST"
                    action="{{ route('inquiries.store') }}"
                    class="space-y-8 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-safari-100 sm:p-10"
                    x-data="{
                        types: @js($selectedTypes),
                        travelers: {{ (int) old('traveler_count', 2) ?: 2 }},
                        tourId: @js((string) $selectedTour),
                        bike: @js($wantsBikeRide),
                        prices: @js($tourPrices),
                        bikePrice: {{ $bikePrice }},
                        money(amount) {
                            return '$' + Math.round(amount).toLocaleString(document.documentElement.lang || 'en');
                        },
                        get count() { return Math.max(1, parseInt(this.travelers) || 1); },
                        get tourTotal() { return (this.prices[this.tourId] || 0) * this.count; },
                        get bikeTotal() { return this.bike ? this.bikePrice * this.count : 0; },
                        addOns: @js($selectedAddOns),
                        addOnPrices: @js($addOnPrices),
                        get pricedAddOns() { return this.addOns.filter((id) => this.addOnPrices[id]); },
                        get addOnsTotal() { return this.pricedAddOns.reduce((sum, id) => sum + this.addOnPrices[id].price * this.count, 0); },
                    }"
                >
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() }}">

                    @if ($errors->any())
                        <div class="rounded-xl bg-red-50 px-5 py-4 text-sm text-red-700 ring-1 ring-red-200" role="alert">
                            {{ __('Please check the highlighted fields below.') }}
                        </div>
                    @endif

                    {{-- Step 1 --}}
                    <fieldset>
                        <legend class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-safari-600 text-sm font-semibold text-white">1</span>
                            <span class="font-display text-2xl font-semibold text-ink-900">{{ __('About you') }}</span>
                        </legend>
                        <div class="mt-6 grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="full_name" class="{{ $label }}">{{ __('Full name') }} <span class="text-safari-600">*</span></label>
                                <input type="text" name="full_name" id="full_name" value="{{ old('full_name') }}" required autocomplete="name" class="{{ $input }} @error('full_name') border-red-400 @enderror">
                                @error('full_name') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="email" class="{{ $label }}">{{ __('Email') }} <span class="text-safari-600">*</span></label>
                                <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="email" class="{{ $input }} @error('email') border-red-400 @enderror">
                                @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="phone" class="{{ $label }}">{{ __('Phone / WhatsApp') }}</label>
                                <input type="tel" name="phone" id="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="+1 555 123 4567" class="{{ $input }}">
                            </div>
                        </div>
                    </fieldset>

                    {{-- Step 2 --}}
                    <div class="border-t border-safari-100 pt-8">
                    <fieldset>
                        <legend class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-safari-600 text-sm font-semibold text-white">2</span>
                            <span class="font-display text-2xl font-semibold text-ink-900">{{ __('Your trip') }}</span>
                        </legend>

                        <div class="mt-6">
                            <p class="{{ $label }}">{{ __('What would you like to experience?') }} <span class="font-normal text-ink-500">{{ __('(choose any)') }}</span></p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($tripTypes as $type)
                                    <button
                                        type="button"
                                        @click="types.includes(@js($type)) ? types = types.filter(t => t !== @js($type)) : types.push(@js($type))"
                                        :class="types.includes(@js($type)) ? 'border-safari-600 bg-safari-600 text-white' : 'border-safari-200 bg-white text-ink-800 hover:border-safari-500'"
                                        :aria-pressed="types.includes(@js($type)).toString()"
                                        class="rounded-sm border px-4 py-2 text-sm font-medium transition"
                                    >{{ $type }}</button>
                                @endforeach
                            </div>
                            <input type="hidden" name="safari_type" :value="types.join(', ')" value="{{ old('safari_type') }}">
                        </div>

                        <div class="mt-6 grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="preferred_travel_dates" class="{{ $label }}">{{ __('Preferred travel dates') }}</label>
                                <input type="text" name="preferred_travel_dates" id="preferred_travel_dates" value="{{ old('preferred_travel_dates') }}" placeholder="{{ __('e.g. July 2027, 10 days') }}" class="{{ $input }}">
                            </div>
                            <div>
                                <label for="traveler_count" class="{{ $label }}">{{ __('Number of travellers') }}</label>
                                <div class="mt-2 flex items-center overflow-hidden rounded-xl border border-safari-200 bg-white shadow-sm">
                                    <button type="button" @click="travelers = Math.max(1, travelers - 1)" class="px-4 py-3 text-lg text-safari-700 hover:bg-safari-50" aria-label="{{ __('Fewer travellers') }}">&minus;</button>
                                    <input type="number" min="1" name="traveler_count" id="traveler_count" x-model.number="travelers" value="{{ old('traveler_count', 2) }}" class="w-full border-0 bg-transparent py-3 text-center text-[15px] font-semibold text-ink-900 outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                                    <button type="button" @click="travelers++" class="px-4 py-3 text-lg text-safari-700 hover:bg-safari-50" aria-label="{{ __('More travellers') }}">+</button>
                                </div>
                                @error('traveler_count') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="countries_of_interest" class="{{ $label }}">{{ __('Places you’d love to visit') }}</label>
                                <input type="text" name="countries_of_interest" id="countries_of_interest" value="{{ old('countries_of_interest') }}" placeholder="{{ __('e.g. Serengeti, Ngorongoro Crater, Zanzibar') }}" class="{{ $input }}">
                            </div>
                        </div>
                    </fieldset>
                    </div>

                    {{-- Step 3 --}}
                    <div class="border-t border-safari-100 pt-8">
                    <fieldset>
                        <legend class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-safari-600 text-sm font-semibold text-white">3</span>
                            <span class="font-display text-2xl font-semibold text-ink-900">{{ __('The details') }}</span>
                        </legend>
                        <div class="mt-6 grid gap-5">
                            <div>
                                <label for="tour_id" class="{{ $label }}">{{ __('Itinerary you’re interested in') }}</label>
                                <select name="tour_id" id="tour_id" x-model="tourId" class="{{ $input }}">
                                    <option value="">{{ __('Not sure yet / design something for me') }}</option>
                                    @foreach ($tours as $tour)
                                        <option value="{{ $tour->id }}" @selected($selectedTour == $tour->id)>{{ $tour->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if ($bikePrice > 0 && $rides->isNotEmpty())
                                <div class="rounded-2xl border p-5 transition" :class="bike ? 'border-safari-500 bg-safari-50' : 'border-safari-200'" data-bike-addon>
                                    <label class="flex cursor-pointer items-start gap-4">
                                        <input type="checkbox" name="wants_bike_ride" value="1" x-model="bike" @checked($wantsBikeRide) class="mt-1 h-5 w-5 rounded border-safari-300 text-safari-600 focus:ring-safari-500">
                                        <span>
                                            <span class="block font-display text-lg font-semibold text-ink-900">{{ __('Add a guided bike ride') }}</span>
                                            <span class="mt-1 block text-sm text-ink-600">
                                                {{ __(':price per person, for each traveller. Ride Lake Duluti, Mto wa Mbu, West Kilimanjaro and more.', ['price' => '$'.number_format($bikePrice)]) }}
                                                <a href="{{ route('cycling.index') }}" target="_blank" class="font-semibold text-safari-700 underline">{{ __('See the bike rides') }}</a>
                                            </span>
                                        </span>
                                    </label>
                                    <div x-show="bike" x-cloak class="mt-4 pl-9">
                                        <label for="bike_ride_id" class="{{ $label }}">{{ __('Which ride?') }}</label>
                                        <select name="bike_ride_id" id="bike_ride_id" class="{{ $input }}">
                                            <option value="">{{ __('Help me choose') }}</option>
                                            @foreach ($rides as $ride)
                                                <option value="{{ $ride->id }}" @selected($selectedRide == $ride->id)>{{ $ride->name }}{{ $ride->rideDistanceLabel() ? ' · '.$ride->rideDistanceLabel() : '' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endif

                            @if ($addOns->isNotEmpty())
                                <fieldset class="space-y-3" data-add-ons>
                                    <legend class="{{ $label }}">{{ __('More add-ons') }} <span class="font-normal text-ink-500">{{ __('(choose any)') }}</span></legend>
                                    @foreach ($addOns as $addOn)
                                        <label class="flex cursor-pointer items-start gap-4 rounded-2xl border p-5 transition" :class="addOns.includes('{{ $addOn->id }}') ? 'border-safari-500 bg-safari-50' : 'border-safari-200'">
                                            <input type="checkbox" name="add_ons[]" value="{{ $addOn->id }}" x-model="addOns" @checked(in_array((string) $addOn->id, $selectedAddOns, true)) class="mt-1 h-5 w-5 rounded border-safari-300 text-safari-600 focus:ring-safari-500">
                                            <span>
                                                <span class="block font-display text-lg font-semibold text-ink-900">{{ $addOn->name }}</span>
                                                <span class="mt-1 block text-sm text-ink-600">
                                                    {{ $addOn->priceLabel() ? __(':price per person', ['price' => $addOn->priceLabel()]) : __('Price on request: we include it in your quote.') }}
                                                    <a href="{{ route('add-ons.show', $addOn->slug) }}" target="_blank" class="font-semibold text-safari-700 underline">{{ __('Details') }}</a>
                                                </span>
                                            </span>
                                        </label>
                                    @endforeach
                                </fieldset>
                            @endif

                            {{-- The estimate: package price, bike rides and add-ons, times the number of travellers. --}}
                            <div x-show="tourTotal > 0 || bikeTotal > 0 || addOnsTotal > 0" x-cloak class="rounded-2xl bg-espresso-950 p-6 text-white" data-estimate>
                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-safari-300">{{ __('Your estimate') }}</p>
                                <dl class="mt-4 space-y-2 text-sm">
                                    <div x-show="tourTotal > 0" class="flex justify-between gap-4">
                                        <dt class="text-white/75">{{ __('Package from') }} <span x-text="money(prices[tourId] || 0)"></span> &times; <span x-text="count"></span></dt>
                                        <dd class="font-semibold" x-text="money(tourTotal)"></dd>
                                    </div>
                                    <div x-show="bikeTotal > 0" class="flex justify-between gap-4">
                                        <dt class="text-white/75">{{ __('Bike ride') }} <span x-text="money(bikePrice)"></span> &times; <span x-text="count"></span></dt>
                                        <dd class="font-semibold" x-text="money(bikeTotal)"></dd>
                                    </div>
                                    <template x-for="id in pricedAddOns" :key="id">
                                        <div class="flex justify-between gap-4">
                                            <dt class="text-white/75"><span x-text="addOnPrices[id].name"></span> <span x-show="addOnPrices[id].range">{{ __('from') }}</span> <span x-text="money(addOnPrices[id].price)"></span> &times; <span x-text="count"></span></dt>
                                            <dd class="font-semibold" x-text="money(addOnPrices[id].price * count)"></dd>
                                        </div>
                                    </template>
                                    <div class="flex justify-between gap-4 border-t border-white/15 pt-3 text-base">
                                        <dt class="font-display">{{ __('Estimated total') }}</dt>
                                        <dd class="font-display text-xl" x-text="money(tourTotal + bikeTotal + addOnsTotal)"></dd>
                                    </div>
                                </dl>
                                <p class="mt-3 text-xs text-white/60">{{ __('An estimate from the lowest package price. Our team confirms the final price in your quote.') }}</p>
                            </div>

                            <div>
                                <label for="message" class="{{ $label }}">{{ __('Tell us more') }}</label>
                                <textarea name="message" id="message" rows="5" placeholder="{{ __('Budget, travel style, special occasions, dietary needs, the wildlife you most want to see…') }}" class="{{ $input }}">{{ old('message', $messageDefault) }}</textarea>
                            </div>

                            <label class="flex cursor-pointer items-start gap-3 text-sm text-ink-700">
                                <input type="checkbox" name="wants_newsletter" value="1" @checked(old('wants_newsletter')) class="mt-0.5 h-5 w-5 rounded border-safari-300 text-safari-600 focus:ring-safari-500">
                                <span>{{ __('Send me news, new journeys and offers by email (you can unsubscribe at any time).') }}</span>
                            </label>
                        </div>
                    </fieldset>
                    </div>

                    <div class="flex flex-col gap-4 border-t border-safari-100 pt-8 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-center gap-2 text-sm text-ink-600">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 text-safari-600"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" /></svg>
                            {{ __('Your details are only used to plan your trip.') }}
                        </p>
                        <button type="submit" class="btn-solid px-10 py-4 text-sm">{{ __('Send My Request') }}</button>
                    </div>
                </form>
            </div>

            <aside class="lg:col-span-4">
                <div class="space-y-6 lg:sticky lg:top-28">
                    <div class="rounded-2xl bg-white p-6 ring-1 ring-safari-100 sm:p-8">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-safari-600">{{ __('What Happens Next') }}</p>
                        <ol class="mt-5 space-y-5">
                            @foreach ([
                                [__('We listen'), __('A safari specialist reviews your request, dates and interests.')],
                                [__('We design'), __('You receive a tailor-made itinerary and a clear quote.')],
                                [__('We refine'), __('We adjust every detail together until it feels just right.')],
                                [__('You travel'), __('We look after you from arrival to departure.')],
                            ] as $index => [$title, $text])
                                <li class="flex gap-4">
                                    <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-safari-100 font-display text-sm font-semibold text-safari-700">{{ $index + 1 }}</span>
                                    <div>
                                        <p class="font-semibold text-ink-900">{{ $title }}</p>
                                        <p class="mt-0.5 text-sm leading-relaxed text-ink-600">{{ $text }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    @include('pages.partials.help-card', ['showPlanButton' => false])
                </div>
            </aside>
        </div>
    </section>
</x-layout>

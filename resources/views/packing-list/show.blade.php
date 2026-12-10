@php
    use App\Support\PackingList;
    use App\Support\Seo\StaticPages;
    use App\Support\SiteImages;

    $heroImage = SiteImages::url('packing_list_hero')
        ?: \App\Models\Mountain::query()->where('slug', 'kilimanjaro')->first()?->getFirstMediaUrl('hero', 'hero')
        ?: null;
    $sections = PackingList::sections();
    $faqs = array_map(fn (array $faq) => ['question' => __($faq['question']), 'answer' => __($faq['answer'])], PackingList::faqs());
    $itemCount = collect($sections)->sum(fn (array $section) => count($section['items']));
    $hasPdf = PackingList::hasPdf();
    $mountainSlugs = \App\Models\Mountain::query()->where('is_published', true)->pluck('slug')->all();
    $summit = PackingList::summitNight();

    $tagStyles = [
        'essential' => 'bg-espresso-950 text-white',
        'recommended' => 'bg-safari-200 text-safari-900',
        'optional' => 'bg-white text-ink-600 ring-1 ring-ink-500/40',
        'provided' => 'bg-[#2c4a63] text-white',
    ];
    $hireStyles = ['yes' => 'bg-[#e4efe2] text-[#2f5d34]', 'possible' => 'bg-safari-100 text-safari-800', 'no' => 'bg-[#f6e3dc] text-[#9a3b25]'];
    $hireLabels = ['yes' => __('Yes'), 'possible' => __('Possible'), 'no' => __('No')];

    $jsonLd = collect([
        \App\Support\Seo::breadcrumbs([
            ['name' => __('Home'), 'url' => route('home')],
            ['name' => __('Kilimanjaro'), 'url' => route('trekking.index')],
            ['name' => __('Kilimanjaro Packing List'), 'url' => route('packing-list')],
        ]),
        \App\Support\Seo::faqPage($faqs),
    ])->filter()->map(fn (array $data) => view('components.json-ld', ['data' => $data])->render())->implode("\n");
@endphp

<x-layout
    :title="StaticPages::title('packing_list')"
    :description="StaticPages::description('packing_list')"
    :canonical="route('packing-list')"
    :image="StaticPages::ogImageUrl('packing_list') ?? $heroImage"
    :jsonLd="$jsonLd"
>
    {{-- Hero --}}
    <section class="relative isolate overflow-hidden bg-espresso-950">
        @if ($heroImage)
            <img src="{{ $heroImage }}" alt="{{ SiteImages::alt('packing_list_hero', __('Climbers on Kilimanjaro')) }}" class="absolute inset-0 h-full w-full object-cover opacity-70">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-espresso-950 via-espresso-950/50 to-espresso-950/30"></div>

        <div class="relative mx-auto max-w-7xl px-6 pb-16 pt-28 sm:px-8 lg:px-12 lg:pb-20 lg:pt-36">
            <nav aria-label="{{ __('Breadcrumb') }}" class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                <span class="mx-2">/</span>
                <a href="{{ route('trekking.index') }}" class="hover:text-white">{{ __('Kilimanjaro') }}</a>
                <span class="mx-2">/</span>
                <span class="text-safari-300">{{ __('Packing List') }}</span>
            </nav>
            <p class="label-caps mt-8 text-safari-300">{{ __('2026 – 2027 edition') }}</p>
            <h1 class="heading-hero mt-5 max-w-4xl text-white">{{ __('Kilimanjaro Packing List') }}</h1>
            <p class="mt-6 max-w-2xl text-lg font-light leading-relaxed text-white/85">{{ __('Every item you need, explained – from the rainforest gate to the roof of Africa. Layering, weight limits, summit-night kit, hire options and a printable checklist, from our Arusha-based mountain team.') }}</p>
            <div class="mt-9 flex flex-wrap gap-4">
                <a href="#free-guide" class="btn-solid">
                    <x-feature-icon name="arrow-down-tray" class="h-4 w-4" />
                    {{ __('Get the free PDF') }}
                </a>
                <a href="#checklist" class="btn-outline-light">{{ __('Go to the checklist') }}</a>
            </div>
        </div>

        {{-- Key numbers --}}
        <div class="relative border-t border-white/10 bg-espresso-950/70 backdrop-blur">
            <dl class="mx-auto grid max-w-7xl grid-cols-2 px-6 sm:px-8 lg:grid-cols-4 lg:px-12">
                @foreach (PackingList::stats() as $stat)
                    <div @class(['flex flex-col py-6 pr-4', 'lg:border-l lg:border-white/10 lg:pl-8' => ! $loop->first])>
                        <dt class="order-2 mt-1 text-sm text-white/70">{{ __($stat['label']) }}</dt>
                        <dd class="font-display text-3xl text-safari-200 sm:text-4xl">{{ $stat['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Introduction and the golden rules --}}
    <section class="bg-safari-50 py-16 lg:py-24">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            <div class="grid gap-10 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <p class="section-kicker">{{ __('Packing for Tanzania’s great mountains') }}</p>
                    <h2 class="heading-lg mt-3 text-ink-900">{{ __('What you carry decides how comfortable – and how safe – you will be') }}</h2>
                    <p class="mt-6 text-[17px] font-light leading-relaxed text-ink-700">{{ __('Whether you are heading for Uhuru Peak on Kilimanjaro, the knife-edge crater rim of Mount Meru, the smoking summit of Ol Doinyo Lengai or the quiet slopes of Mount Hanang, this is the packing list we give every Serengeti Kingdom Adventures climber. Each item is explained: what it is for, how many to bring, and whether it rides in your day pack or in the duffel your porter carries.') }}</p>
                </div>
                <div class="lg:col-span-5">
                    <div class="rounded-2xl bg-espresso-950 p-7 text-white">
                        <p class="font-display text-4xl italic text-safari-200">“Pole pole”</p>
                        <p class="mt-3 text-sm leading-relaxed text-white/80">{{ __('Swahili for “slowly, slowly” – the first thing every Kilimanjaro guide will tell you, and the best advice in this guide.') }}</p>
                        <p class="mt-5 border-t border-white/10 pt-5 text-xs leading-relaxed text-white/60">{{ __('Prepared by the Serengeti Kingdom Adventures mountain team in Arusha.') }}</p>
                    </div>
                </div>
            </div>

            <h3 class="mt-16 font-display text-2xl text-ink-900">{{ __('The five golden rules') }}</h3>
            <ol class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                @foreach (PackingList::goldenRules() as $rule)
                    <li class="rounded-xl border-t-4 border-safari-500 bg-white p-6 shadow-sm">
                        <span class="font-display text-3xl text-safari-600">{{ $loop->iteration }}</span>
                        <p class="mt-2 font-semibold text-ink-900">{{ __($rule['title']) }}</p>
                        <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ __($rule['text']) }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Climate zones and layering --}}
    <section class="py-16 lg:py-24">
        <div class="mx-auto grid max-w-7xl gap-14 px-6 sm:px-8 lg:grid-cols-12 lg:px-12">
            <div class="lg:col-span-5">
                <p class="section-kicker">{{ __('Understanding the climate') }}</p>
                <h2 class="heading-lg mt-3 text-ink-900">{{ __('From rainforest to arctic summit') }}</h2>
                <p class="mt-6 text-[17px] font-light leading-relaxed text-ink-700">{{ __('Climbing Kilimanjaro is like walking from the equator to the pole in a week. Temperatures fall roughly 6–7°C for every 1,000 m you climb, and the summit wind can make -15°C feel far colder. Every item on this list exists because of one of these zones.') }}</p>
                <p class="mt-5 text-sm leading-relaxed text-ink-600">{{ __('The dry seasons (January to early March and June to October) are the most popular times to climb; in the rainy months, add extra dry bags and make sure your shell is fully waterproof.') }}</p>
            </div>
            <ol class="space-y-2 lg:col-span-7">
                @foreach (PackingList::zones() as $zone)
                    <li class="flex items-stretch overflow-hidden rounded-xl bg-white ring-1 ring-safari-100">
                        <span class="w-3 shrink-0 sm:w-4" style="background: {{ $zone['color'] }}"></span>
                        <div class="flex flex-1 flex-wrap items-center justify-between gap-x-6 gap-y-1 px-5 py-4">
                            <div>
                                <p class="font-semibold text-ink-900">{{ __($zone['name']) }}</p>
                                <p class="text-sm text-ink-500">{{ $zone['altitude'] }} · {{ __($zone['temperature']) }}</p>
                            </div>
                            <p class="text-sm italic text-safari-700">{{ __($zone['wear']) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="mx-auto mt-16 max-w-7xl px-6 sm:px-8 lg:px-12">
            <h3 class="font-display text-2xl text-ink-900">{{ __('The layering system') }}</h3>
            <p class="mt-3 max-w-3xl text-ink-700">{{ __('Instead of one heavy coat, you wear thin layers that each do one job. Open zips and remove layers before you sweat; add a layer before you feel cold at rest stops. On summit night you will wear all four.') }}</p>
            <ol class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (PackingList::layers() as $layer)
                    <li class="rounded-xl p-6 text-white" style="background: {{ ['#7f9e64', '#4c7a5c', '#2f5644', '#1f3a30'][$loop->index] }}">
                        <span class="font-display text-3xl text-white/60">{{ $loop->iteration }}</span>
                        <p class="mt-2 text-lg font-semibold">{{ __($layer['name']) }}</p>
                        <p class="text-sm text-white/75">{{ __($layer['job']) }}</p>
                        <p class="mt-4 border-t border-white/20 pt-4 text-sm">{{ __($layer['items']) }}</p>
                    </li>
                @endforeach
            </ol>
            <p class="mt-6 rounded-xl border-l-4 border-[#a8432a] bg-[#f8ebe5] p-5 text-sm leading-relaxed text-ink-800">
                <strong>{{ __('Why “no cotton”?') }}</strong>
                {{ __('Cotton absorbs water and takes hours to dry, pulling heat from your body. Jeans, cotton T-shirts and cotton socks are the most common cause of cold, miserable climbers. Choose merino wool, polyester, nylon or blends.') }}
            </p>
        </div>
    </section>

    {{-- What goes where --}}
    <section class="bg-safari-50 py-16 lg:py-24">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            <p class="section-kicker">{{ __('Before you pack') }}</p>
            <h2 class="heading-lg mt-3 text-ink-900">{{ __('What goes where') }}</h2>
            <p class="mt-5 max-w-3xl text-[17px] font-light leading-relaxed text-ink-700">{{ __('You will split your belongings four ways before the climb begins. Your fully packed duffel must stay at or under 32 lb (14.5 kg) – the limit Kilimanjaro National Park sets for each porter.') }}</p>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (PackingList::whatGoesWhere() as $place)
                    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-safari-100">
                        <div class="p-5 text-white" style="background: {{ ['#1f3a30', '#a8532e', '#b98a3a', '#2c4a63'][$loop->index] }}">
                            <p class="text-lg font-semibold">{{ __($place['title']) }}</p>
                            <p class="text-sm text-white/80">{{ __($place['text']) }}</p>
                        </div>
                        <ul class="divide-y divide-dashed divide-safari-100 px-5 py-2 text-sm text-ink-700">
                            @foreach ($place['items'] as $thing)
                                <li class="py-2.5">{{ __($thing) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            <p class="mt-6 rounded-xl border-l-4 border-safari-500 bg-white p-5 text-sm leading-relaxed text-ink-800">
                <strong>{{ __('Flying on after the climb?') }}</strong>
                {{ __('Light-aircraft flights to safari camps and Zanzibar allow about 15 kg (33 lb) of checked luggage per person in a soft-sided bag, plus one piece of hand luggage. Hiring bulky items – sleeping bag, down jacket, poles – in Arusha keeps your travel load light.') }}
            </p>
        </div>
    </section>

    {{-- The packing list, with a checklist kept in this browser --}}
    <section
        id="checklist"
        class="scroll-mt-24 py-16 lg:py-24"
        x-data="{
            packed: [],
            total: {{ $itemCount }},
            init() { try { this.packed = JSON.parse(localStorage.getItem('es_packing_list') || '[]'); } catch { this.packed = []; } },
            toggle(key) { this.packed = this.packed.includes(key) ? this.packed.filter((item) => item !== key) : [...this.packed, key]; try { localStorage.setItem('es_packing_list', JSON.stringify(this.packed)); } catch {} },
            reset() { this.packed = []; try { localStorage.removeItem('es_packing_list'); } catch {} },
        }"
    >
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            <p class="section-kicker">{{ __('The packing list') }}</p>
            <h2 class="heading-lg mt-3 text-ink-900">{{ __(':count items, explained one by one', ['count' => $itemCount]) }}</h2>
            <p class="mt-5 max-w-3xl text-[17px] font-light leading-relaxed text-ink-700">{{ __('Tick each item as it goes in your bag – your ticks are saved on this device. The list is complete for Kilimanjaro; the section after it shows what to change for Mount Meru, Ol Doinyo Lengai and Mount Hanang.') }}</p>

            <div class="mt-6 flex flex-wrap items-center gap-2 text-xs">
                @foreach (PackingList::TAGS as $tag => $label)
                    <span class="rounded-full px-3 py-1 font-semibold uppercase tracking-wider {{ $tagStyles[$tag] }}">{{ __($label) }}</span>
                @endforeach
                <span class="rounded-full bg-[#f6e3dc] px-3 py-1 font-semibold text-[#9a3b25]">{{ __('Day pack') }}</span>
                <span class="rounded-full bg-[#e3ebf3] px-3 py-1 font-semibold text-[#2c4a63]">{{ __('Can hire') }}</span>
            </div>

            <div class="mt-12 grid gap-12 lg:grid-cols-12">
                {{-- Contents and progress --}}
                <aside class="lg:col-span-3">
                    <div class="space-y-6 lg:sticky lg:top-28">
                        <div class="rounded-2xl bg-safari-50 p-5">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-safari-700">{{ __('Your progress') }}</p>
                            <p class="mt-2 font-display text-2xl text-ink-900"><span x-text="packed.length">0</span> / {{ $itemCount }} <span class="text-base text-ink-600">{{ __('packed') }}</span></p>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-white">
                                <div class="h-full rounded-full bg-safari-600 transition-all duration-500" :style="`width: ${Math.round(packed.length / total * 100)}%`" style="width: 0"></div>
                            </div>
                            <button type="button" x-show="packed.length" x-cloak @click="reset()" class="mt-3 text-xs font-semibold text-safari-700 underline underline-offset-2">{{ __('Clear my ticks') }}</button>
                        </div>
                        <nav aria-label="{{ __('Packing list sections') }}" class="hidden lg:block">
                            <ul class="space-y-0.5 text-sm">
                                @foreach ($sections as $key => $section)
                                    <li><a href="#pack-{{ $key }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-ink-700 transition hover:bg-safari-50 hover:text-safari-700"><x-feature-icon :name="$section['icon']" class="h-4 w-4 text-safari-600" />{{ __($section['title']) }}</a></li>
                                @endforeach
                                <li><a href="#summit-night" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-ink-700 transition hover:bg-safari-50 hover:text-safari-700"><x-feature-icon name="moon" class="h-4 w-4 text-safari-600" />{{ __('Summit night') }}</a></li>
                            </ul>
                        </nav>
                        <a href="#free-guide" class="flex items-center gap-3 rounded-2xl bg-espresso-950 p-5 text-white transition hover:bg-espresso-800">
                            <x-feature-icon name="arrow-down-tray" class="h-6 w-6 shrink-0 text-safari-300" />
                            <span>
                                <span class="block font-semibold">{{ __('Printable checklist') }}</span>
                                <span class="block text-xs text-white/70">{{ __('Get the free 24-page PDF') }}</span>
                            </span>
                        </a>
                    </div>
                </aside>

                {{-- Sections --}}
                <div class="space-y-16 lg:col-span-9">
                    @foreach ($sections as $key => $section)
                        <div id="pack-{{ $key }}" class="scroll-mt-28">
                            <div class="flex items-center gap-4 border-b-2 border-ink-900 pb-4">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#1f3a30] text-safari-100"><x-feature-icon :name="$section['icon']" class="h-6 w-6" /></span>
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-safari-600">{{ __('Packing list') }} · {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</p>
                                    <h3 class="font-display text-2xl text-ink-900 sm:text-3xl">{{ __($section['title']) }}</h3>
                                </div>
                            </div>
                            <p class="mt-4 text-ink-700">{{ __($section['intro']) }}</p>

                            <ul class="mt-4 divide-y divide-safari-100 border-y border-safari-100">
                                @foreach ($section['items'] as $index => $item)
                                    @php($itemKey = $key.'-'.$index)
                                    <li class="py-4">
                                        <label class="flex cursor-pointer gap-4">
                                            <input type="checkbox" class="mt-1 h-5 w-5 shrink-0 rounded border-safari-300 text-safari-600 focus:ring-safari-500" :checked="packed.includes('{{ $itemKey }}')" @change="toggle('{{ $itemKey }}')">
                                            <span class="grid min-w-0 flex-1 gap-2 sm:grid-cols-[minmax(0,14rem)_1fr_auto] sm:gap-6">
                                                <span :class="packed.includes('{{ $itemKey }}') && 'line-through decoration-safari-400'">
                                                    <span class="block font-semibold leading-snug text-ink-900">{{ __($item['name']) }}</span>
                                                    <span class="mt-0.5 block text-sm font-semibold text-safari-600">{{ __($item['qty']) }}</span>
                                                </span>
                                                <span class="text-sm leading-relaxed text-ink-600">{{ __($item['text']) }}</span>
                                                <span class="flex flex-wrap items-start gap-1.5 sm:w-32 sm:flex-col sm:items-end">
                                                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider {{ $tagStyles[$item['tag']] }}">{{ __(PackingList::TAGS[$item['tag']]) }}</span>
                                                    @if ($item['day'])<span class="rounded-full bg-[#f6e3dc] px-2.5 py-0.5 text-[11px] font-semibold text-[#9a3b25]">{{ __('Day pack') }}</span>@endif
                                                    @if ($item['hire'])<span class="rounded-full bg-[#e3ebf3] px-2.5 py-0.5 text-[11px] font-semibold text-[#2c4a63]">{{ __('Can hire') }}</span>@endif
                                                </span>
                                            </span>
                                        </label>
                                    </li>
                                @endforeach
                            </ul>

                            @if ($section['tip'])
                                <p class="mt-5 rounded-xl bg-safari-50 p-5 text-sm leading-relaxed text-ink-800"><strong class="text-[#1f3a30]">{{ __('Guide’s tip') }}</strong> {{ __($section['tip']) }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Summit night --}}
    <section id="summit-night" class="scroll-mt-24 bg-[#1f3a30] py-16 text-white lg:py-24">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            <p class="label-caps text-safari-300">{{ __('The big night') }}</p>
            <h2 class="heading-lg mt-3">{{ __('Summit night: what you wear and carry') }}</h2>
            <p class="mt-5 max-w-3xl text-[17px] font-light leading-relaxed text-white/80">{{ __('The summit push is the coldest, darkest and longest day of the climb – often 12 hours or more on your feet, starting around midnight in temperatures from -7°C to -20°C with wind. Lay out this outfit before you sleep at high camp so you can dress in the dark.') }}</p>

            <div class="mt-12 grid gap-10 lg:grid-cols-12">
                <dl class="divide-y divide-white/10 lg:col-span-6">
                    @foreach ($summit['outfit'] as $part)
                        <div class="py-4">
                            <dt class="font-semibold text-safari-200">{{ __($part['part']) }}</dt>
                            <dd class="mt-1 text-sm leading-relaxed text-white/80">{{ __($part['text']) }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="space-y-10 lg:col-span-6">
                    <div>
                        <p class="font-semibold">{{ __('A typical summit night') }}</p>
                        <ol class="mt-4 space-y-4 border-l border-safari-400/50 pl-6">
                            @foreach ($summit['timeline'] as $step)
                                <li class="relative">
                                    <span class="absolute -left-[1.85rem] top-1.5 h-2.5 w-2.5 rounded-full bg-safari-400"></span>
                                    <p class="font-display text-lg text-safari-200">{{ $step['time'] }}</p>
                                    <p class="text-sm text-white/80">{{ __($step['text']) }}</p>
                                </li>
                            @endforeach
                        </ol>
                        <p class="mt-4 text-xs text-white/50">{{ __('Times are approximate and vary by route, weather and your pace. Your guide sets the schedule.') }}</p>
                    </div>
                    <div>
                        <p class="font-semibold">{{ __('In your day pack') }}</p>
                        <ul class="mt-3 grid gap-2 text-sm text-white/80 sm:grid-cols-2">
                            @foreach ($summit['daypack'] as $thing)
                                <li class="flex gap-2"><x-feature-icon name="check-circle" class="h-5 w-5 shrink-0 text-safari-300" />{{ __($thing) }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
            <p class="mt-12 rounded-xl border-l-4 border-[#e08a63] bg-white/5 p-5 text-sm leading-relaxed text-white/90">
                <strong>{{ __('Listen to your body – and your guide.') }}</strong>
                {{ __('Headache, nausea, dizziness, unusual breathlessness or confusion can be signs of altitude sickness. Tell your guide immediately; the cure is to descend. Your guide’s decision to turn around is always final.') }}
            </p>
        </div>
    </section>

    {{-- The other mountains --}}
    <section class="py-16 lg:py-24">
        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12">
            <p class="section-kicker">{{ __('Mountain by mountain') }}</p>
            <h2 class="heading-lg mt-3 text-ink-900">{{ __('Adjusting the list for your climb') }}</h2>
            <div class="mt-10 grid gap-6 lg:grid-cols-3">
                @foreach (PackingList::otherMountains() as $mountain)
                    <article class="flex flex-col rounded-2xl bg-safari-50 p-7">
                        <h3 class="font-display text-2xl text-ink-900">{{ __($mountain['name']) }}</h3>
                        <p class="text-sm font-semibold text-safari-600">{{ $mountain['height'] }}</p>
                        <p class="mt-4 text-sm leading-relaxed text-ink-700">{{ __($mountain['different']) }}</p>
                        <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#1f3a30]">{{ __('Pack') }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-ink-700">{{ __($mountain['pack']) }}</p>
                        <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#a8432a]">{{ __('You can leave') }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-ink-700">{{ __($mountain['leave']) }}</p>
                        @if (in_array($mountain['slug'], $mountainSlugs, true))
                            <a href="{{ route('mountains.show', $mountain['slug']) }}" class="mt-6 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-safari-700 hover:text-safari-800">{{ __('Climbing :mountain', ['mountain' => __($mountain['name'])]) }} <span aria-hidden="true">&rarr;</span></a>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Rent or bring, and the timeline --}}
    <section id="rent-or-bring" class="scroll-mt-24 bg-safari-50 py-16 lg:py-24">
        <div class="mx-auto grid max-w-7xl gap-14 px-6 sm:px-8 lg:grid-cols-12 lg:px-12">
            <div class="lg:col-span-6">
                <p class="section-kicker">{{ __('Planning') }}</p>
                <h2 class="heading-lg mt-3 text-ink-900">{{ __('Rent or bring?') }}</h2>
                <p class="mt-5 text-ink-700">{{ __('Buying a full high-altitude kit can cost well over US$1,000. If this is a once-in-a-lifetime climb, hiring the bulky cold-weather items in Arusha is sensible. Tell us what you would like to hire when you book, so it is ready and fitted before your climb.') }}</p>
                <div class="mt-8 overflow-hidden rounded-xl bg-white ring-1 ring-safari-100">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-espresso-950 text-xs uppercase tracking-wider text-white">
                            <tr>
                                <th class="px-4 py-3 font-semibold">{{ __('Item') }}</th>
                                <th class="px-4 py-3 font-semibold">{{ __('Hire?') }}</th>
                                <th class="hidden px-4 py-3 font-semibold sm:table-cell">{{ __('Our advice') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-safari-100">
                            @foreach (PackingList::rentOrBring() as $row)
                                <tr>
                                    <td class="px-4 py-3 align-top font-semibold text-ink-900">{{ __($row['item']) }}<span class="mt-1 block text-xs font-normal text-ink-600 sm:hidden">{{ __($row['advice']) }}</span></td>
                                    <td class="px-4 py-3 align-top"><span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase {{ $hireStyles[$row['hire']] }}">{{ $hireLabels[$row['hire']] }}</span></td>
                                    <td class="hidden px-4 py-3 align-top text-ink-600 sm:table-cell">{{ __($row['advice']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="lg:col-span-6">
                <h2 class="heading-lg text-ink-900 lg:mt-10">{{ __('Your preparation timeline') }}</h2>
                <ol class="mt-8 space-y-4">
                    @foreach (PackingList::timeline() as $stage)
                        <li class="grid overflow-hidden rounded-xl bg-white ring-1 ring-safari-100 sm:grid-cols-[8rem_1fr]">
                            <p class="bg-[#1f3a30] px-5 py-4 font-display text-xl text-safari-100">{{ __($stage['when']) }}</p>
                            <ul class="list-disc space-y-1 py-4 pl-9 pr-5 text-sm text-ink-700 marker:text-safari-500">
                                @foreach ($stage['tasks'] as $task)
                                    <li>{{ __($task) }}</li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- Questions --}}
    <section class="py-16 lg:py-24">
        <div class="mx-auto max-w-4xl px-6 sm:px-8">
            <p class="section-kicker text-center">{{ __('Good to know') }}</p>
            <h2 class="heading-lg mt-3 text-center text-ink-900">{{ __('Questions & pro tips') }}</h2>
            <div class="mt-10 divide-y divide-safari-100 border-y border-safari-100">
                @foreach ($faqs as $faq)
                    <details class="group py-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-ink-900">
                            {{ $faq['question'] }}
                            <span class="text-xl text-safari-600 transition group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <p class="mt-3 leading-relaxed text-ink-700">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- The free PDF --}}
    <section id="free-guide" class="scroll-mt-24 bg-espresso-950 py-16 text-white lg:py-24">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-6 sm:px-8 lg:grid-cols-2 lg:px-12">
            {{-- The guide's cover --}}
            <div class="mx-auto w-full max-w-sm">
                <div class="relative aspect-[1/1.414] overflow-hidden rounded-lg shadow-2xl ring-1 ring-white/10" style="background: linear-gradient(180deg, #16263a 0%, #3b4560 45%, #c98a5b 78%, #1d2f22 100%)">
                    <svg viewBox="0 0 300 300" class="absolute inset-x-0 bottom-0 w-full" aria-hidden="true">
                        <path d="M0 300 L0 230 L40 205 L60 180 L75 195 L95 175 L150 95 L190 92 L215 120 L300 205 L300 300 Z" fill="#454566" />
                        <path d="M150 95 L190 92 L205 110 L195 105 L185 115 L175 104 L165 116 L156 104 L146 108 Z" fill="#f2ede6" />
                        <path d="M0 300 L0 262 C80 245 220 245 300 265 L300 300 Z" fill="#1d2f22" />
                    </svg>
                    <div class="relative p-7">
                        <p class="font-display text-lg tracking-[0.25em] text-white">SERENGETI</p>
                        <p class="font-display text-lg tracking-[0.25em] text-safari-300">KINGDOM</p>
                        <p class="mt-1 text-[8px] uppercase tracking-[0.2em] text-white/60">{{ __('2026 – 2027 edition') }}</p>
                    </div>
                    <div class="absolute inset-x-0 bottom-0 p-7">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.25em] text-safari-300">The complete</p>
                        <p class="font-display text-4xl text-white">Mountain</p>
                        <p class="font-display text-4xl italic text-safari-300">Packing Guide</p>
                    </div>
                </div>
            </div>

            <div
                x-data="{
                    sending: false,
                    message: '',
                    error: '',
                    downloadUrl: null,
                    remembered: null,
                    init() {
                        // Someone who has already left their details gets the download, not the form again.
                        try { this.remembered = JSON.parse(localStorage.getItem('es_packing_guide') || 'null'); } catch { this.remembered = null; }
                    },
                    forget() {
                        this.remembered = null;
                        try { localStorage.removeItem('es_packing_guide'); } catch {}
                        this.$nextTick(() => document.getElementById('guide-name')?.focus());
                    },
                    async send(form, body) {
                        this.sending = true;
                        this.error = '';
                        try {
                            const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
                            const data = await response.json().catch(() => ({}));
                            if (!response.ok) {
                                this.error = (data.errors && Object.values(data.errors)[0][0]) || data.message || form.dataset.errorMessage;
                                return null;
                            }
                            try {
                                localStorage.setItem('es_packing_guide', JSON.stringify({ name: body.get('name'), email: body.get('email') }));
                                localStorage.setItem('es_newsletter_subscribed', '1');
                            } catch {}
                            return data;
                        } catch {
                            this.error = form.dataset.errorMessage;
                            return null;
                        } finally {
                            this.sending = false;
                        }
                    },
                    async submit(form) {
                        const data = await this.send(form, new FormData(form));
                        if (data) {
                            this.message = data.message;
                            this.downloadUrl = data.download_url;
                        }
                    },
                    async downloadAgain(form) {
                        const body = new FormData(form);
                        body.set('name', this.remembered.name);
                        body.set('email', this.remembered.email);
                        const data = await this.send(form, body);
                        if (data && data.download_url) {
                            window.location = data.download_url;
                        } else if (data) {
                            this.message = data.message;
                        }
                    },
                }"
            >
                <p class="label-caps text-safari-300">{{ __('Free PDF · 24 pages') }}</p>
                <h2 class="heading-lg mt-3">{{ __('Get the Mountain Packing Guide') }}</h2>
                <p class="mt-5 text-white/80">{{ __('The whole list with every item explained, the summit-night outfit, Meru, Lengai and Hanang notes, the rent-or-bring table and a printable checklist. Leave your name and email and we will send it to your inbox.') }}</p>

                <form x-ref="form" x-show="!message && !remembered" method="POST" action="{{ route('packing-list.request') }}" data-error-message="{{ __('Something went wrong. Please try again.') }}" @submit.prevent="submit($el)" class="relative mt-8 grid gap-3 sm:grid-cols-2">
                    <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
                        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>
                    <label class="sr-only" for="guide-name">{{ __('Your name') }}</label>
                    <input type="text" id="guide-name" name="name" required maxlength="100" autocomplete="name" placeholder="{{ __('Your name') }}" class="w-full rounded-sm border border-white/15 bg-white/5 px-4 py-3.5 text-white placeholder:text-safari-300/70 focus:border-safari-400 focus:outline-none focus:ring-1 focus:ring-safari-400">
                    <label class="sr-only" for="guide-email">{{ __('Email address') }}</label>
                    <input type="email" id="guide-email" name="email" required maxlength="255" autocomplete="email" placeholder="{{ __('Email address') }}" class="w-full rounded-sm border border-white/15 bg-white/5 px-4 py-3.5 text-white placeholder:text-safari-300/70 focus:border-safari-400 focus:outline-none focus:ring-1 focus:ring-safari-400">
                    <button type="submit" class="btn-solid py-4 sm:col-span-2" :disabled="sending">
                        <x-feature-icon name="envelope" class="h-4 w-4" />
                        <span x-text="sending ? @js(__('Sending…')) : @js(__('Email me the free PDF'))">{{ __('Email me the free PDF') }}</span>
                    </button>
                    <p x-show="error" x-cloak x-text="error" class="text-sm text-red-300 sm:col-span-2" role="alert"></p>
                    <p class="text-xs text-safari-300 sm:col-span-2">
                        {{ __('We will also send you our newsletter with new journeys and offers. Unsubscribe at any time.') }}
                        <a href="{{ route('pages.show', 'privacy-policy') }}" class="underline underline-offset-2">{{ __('Privacy Policy') }}</a>
                    </p>
                </form>

                {{-- Back again: straight to the download, no second email. --}}
                <div x-show="remembered && !message" x-cloak class="mt-8 rounded-xl bg-white/5 p-6 ring-1 ring-white/10">
                    <p class="flex items-start gap-3 text-white">
                        <x-feature-icon name="check-circle" class="h-6 w-6 shrink-0 text-safari-300" />
                        <span>{{ __('Welcome back') }}<span x-text="remembered ? ', ' + remembered.name : ''"></span>. {{ __('You already have the guide – download it again below.') }}</span>
                    </p>
                    <button type="button" @click="downloadAgain($refs.form)" :disabled="sending" class="btn-solid mt-5">
                        <x-feature-icon name="arrow-down-tray" class="h-4 w-4" />
                        <span x-text="sending ? @js(__('Preparing…')) : @js(__('Download the PDF'))">{{ __('Download the PDF') }}</span>
                    </button>
                    <p x-show="error" x-cloak x-text="error" class="mt-3 text-sm text-red-300" role="alert"></p>
                    <button type="button" @click="forget()" class="mt-4 block text-xs text-safari-300 underline underline-offset-2 hover:text-white">
                        {{ __('Not you?') }} <span x-text="remembered ? remembered.email : ''"></span> &middot; {{ __('Use another email') }}
                    </button>
                </div>

                <div x-show="message" x-cloak class="mt-8 rounded-xl bg-white/5 p-6 ring-1 ring-white/10" role="status" aria-live="polite">
                    <p class="flex items-start gap-3 text-white"><x-feature-icon name="check-circle" class="h-6 w-6 shrink-0 text-safari-300" /><span x-text="message"></span></p>
                    <a x-show="downloadUrl" :href="downloadUrl" class="btn-solid mt-5">
                        <x-feature-icon name="arrow-down-tray" class="h-4 w-4" />
                        {{ __('Download the PDF') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Contact --}}
    <section class="py-16 lg:py-20">
        <div class="mx-auto max-w-3xl px-6 text-center sm:px-8">
            <h2 class="heading-lg text-ink-900">{{ __('Questions about your kit?') }}</h2>
            <p class="mt-5 text-[17px] font-light leading-relaxed text-ink-700">{{ __('Our mountain team has packed for thousands of climbers. If you are unsure about an item, want to hire gear in Arusha, or need advice for your route, get in touch – we would much rather answer a question now than have you cold on the mountain.') }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-4">
                <a href="{{ route('trekking.index') }}" class="btn-solid">{{ __('All Kilimanjaro climbs') }}</a>
                <a href="{{ route('plan-safari') }}" class="btn-outline">{{ __('Plan Your Safari') }}</a>
            </div>
            <p class="mt-10 text-xs text-ink-500">{{ __('This guide is general advice. Weather, park regulations and entry requirements change; always check the latest information and follow your guide’s instructions on the mountain.') }}</p>
        </div>
    </section>
</x-layout>

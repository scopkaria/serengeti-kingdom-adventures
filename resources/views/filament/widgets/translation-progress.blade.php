<x-filament-widgets::widget>
    <x-filament::section heading="Translations" description="Pages whose title and main text exist in each language.">
        <div style="display:flex;flex-direction:column;gap:1rem">
            @foreach ($this->getProgress() as $locale => $row)
                @php
                    $color = $row['percent'] >= 90 ? '#16a34a' : ($row['percent'] >= 60 ? '#d97706' : '#dc2626');
                @endphp
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:.85rem;margin-bottom:.35rem">
                        <span style="font-weight:600">
                            <span style="display:inline-block;min-width:1.9rem;padding:.05rem .35rem;margin-right:.35rem;border-radius:.35rem;background:rgba(128,128,128,.15);font-size:.7rem;font-weight:700;text-align:center">{{ strtoupper($locale) }}</span>{{ $row['name'] }}
                        </span>
                        <span style="opacity:.7">{{ $row['done'] }} / {{ $row['total'] }}</span>
                    </div>
                    <div style="height:.5rem;border-radius:999px;background:rgba(128,128,128,.18);overflow:hidden">
                        <div style="height:100%;width:{{ $row['percent'] }}%;background:{{ $color }};border-radius:999px"></div>
                    </div>
                </div>
            @endforeach
            <p style="font-size:.78rem;opacity:.7;margin:0">
                Missing languages show as grey tags in the lists of tours, destinations, lodges, posts and pages. Open a page, pick the language in the top-right switcher, or use “Translate” to fill it in automatically.
            </p>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

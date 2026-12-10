<x-filament-panels::page>
    @php
        $locale = $this->getActiveLocale();
        $stats = $this->getStats($locale);
        $duplicates = $this->getDuplicates($locale);
        $colors = ['good' => '#16a34a', 'ok' => '#d97706', 'bad' => '#dc2626', null => '#9ca3af'];
        $card = 'padding:1rem 1.25rem;border:1px solid rgba(128,128,128,.22);border-radius:.85rem;display:flex;flex-direction:column;gap:.25rem';
    @endphp

    <div style="display:flex;flex-direction:column;gap:1.25rem">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:.5rem;font-size:.85rem;opacity:.8">
            <span>Showing <strong>{{ $this->getLocaleNames()[$locale] }}</strong> (change the language with the table filter below).</span>
            @if ($last = $this->getLastFullAnalysis())
                <span>{{ $last }}</span>
            @endif
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:.85rem">
            @foreach ([['Average SEO score', $stats['seo']], ['Average readability', $stats['readability']]] as [$label, $score])
                @php($band = \App\Models\SeoReport::band($score))
                <div style="{{ $card }}">
                    <span style="font-size:.8rem;opacity:.7">{{ $label }}</span>
                    <span style="font-size:2rem;font-weight:700;line-height:1.1;color:{{ $colors[$band] }}">{{ $score ?? '–' }}<span style="font-size:1rem;opacity:.6">/100</span></span>
                </div>
            @endforeach
            <div style="{{ $card }}">
                <span style="font-size:.8rem;opacity:.7">Pages analysed</span>
                <span style="font-size:2rem;font-weight:700;line-height:1.1">{{ $stats['analysed'] }}<span style="font-size:1rem;opacity:.6"> / {{ $stats['pages'] }}</span></span>
                @if ($stats['unreachable'])
                    <span style="font-size:.75rem;color:#dc2626">{{ $stats['unreachable'] }} could not be opened</span>
                @endif
            </div>
            <div style="{{ $card }}">
                <span style="font-size:.8rem;opacity:.7">SEO scores</span>
                <div style="display:flex;gap:.9rem;margin-top:.35rem;font-size:.9rem">
                    <span><span style="display:inline-block;width:.6rem;height:.6rem;border-radius:999px;background:{{ $colors['good'] }}"></span> {{ $stats['bands']['good'] }} good</span>
                    <span><span style="display:inline-block;width:.6rem;height:.6rem;border-radius:999px;background:{{ $colors['ok'] }}"></span> {{ $stats['bands']['ok'] }} fair</span>
                    <span><span style="display:inline-block;width:.6rem;height:.6rem;border-radius:999px;background:{{ $colors['bad'] }}"></span> {{ $stats['bands']['bad'] }} poor</span>
                </div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(20rem,1fr));gap:.85rem">
            <x-filament::section heading="What to fix" description="Pages with each problem. Pick a problem in the table filter to list them.">
                @if ($stats['issues'])
                    <ul style="display:flex;flex-direction:column;gap:.4rem;margin:0;padding:0;list-style:none;font-size:.875rem">
                        @foreach (collect($stats['issues'])->sortDesc() as $id => $count)
                            <li style="display:flex;justify-content:space-between;gap:1rem">
                                <span>{{ \App\Filament\Pages\SeoDashboard::ISSUES[$id] }}</span>
                                <strong>{{ $count }}</strong>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p style="font-size:.875rem;opacity:.75">Nothing to fix yet — or nothing analysed yet.</p>
                @endif
            </x-filament::section>

            <x-filament::section heading="Duplicate titles & descriptions" description="Each page should have its own title and meta description.">
                @if ($duplicates['title']->isEmpty() && $duplicates['meta_description']->isEmpty())
                    <p style="font-size:.875rem;opacity:.75">No duplicates found.</p>
                @else
                    <div style="display:flex;flex-direction:column;gap:.75rem;font-size:.85rem">
                        @foreach (['title' => 'Same title', 'meta_description' => 'Same description'] as $field => $heading)
                            @foreach ($duplicates[$field] as $group)
                                <div>
                                    <div style="font-weight:600">{{ $heading }}: “{{ \Illuminate\Support\Str::limit($group->first()->{$field}, 80) }}”</div>
                                    <div style="opacity:.75">{{ $group->pluck('label')->implode(' · ') }}</div>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>

@php
    /** @var \App\Models\SeoReport|null $report */
    $colors = ['good' => '#16a34a', 'ok' => '#d97706', 'bad' => '#dc2626', null => '#9ca3af'];
    $labels = ['good' => 'Good', 'ok' => 'Needs improvement', 'bad' => 'Poor', null => 'Not analysed'];
    $groups = [
        'seo' => ['title' => 'SEO analysis', 'score' => $report?->seo_score],
        'readability' => ['title' => 'Readability analysis', 'score' => $report?->readability_score],
    ];
    $order = ['bad' => 0, 'ok' => 1, 'good' => 2];
@endphp

<div style="display:flex;flex-direction:column;gap:1rem">
    @if (! $report)
        <p style="font-size:.875rem;opacity:.75">
            This page has not been analysed in {{ $localeName }} yet. Save it, or press <strong>Analyse now</strong>, and the published page will be checked as Google sees it.
        </p>
    @elseif (! $report->isReachable())
        <p style="font-size:.875rem;color:#dc2626">
            The page could not be analysed: {{ $report->url }} answered with HTTP {{ $report->status_code }}. Check that it is published.
        </p>
    @else
        <div style="display:flex;flex-wrap:wrap;gap:.75rem">
            @foreach ($groups as $group)
                @php($band = \App\Models\SeoReport::band($group['score']))
                <div style="display:flex;align-items:center;gap:.75rem;padding:.75rem 1rem;border:1px solid rgba(128,128,128,.25);border-radius:.75rem;min-width:13rem;flex:1">
                    <div style="width:3.25rem;height:3.25rem;border-radius:999px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.05rem;color:#fff;background:{{ $colors[$band] }}">
                        {{ $group['score'] ?? '–' }}
                    </div>
                    <div>
                        <div style="font-weight:600;font-size:.875rem">{{ $group['title'] }}</div>
                        <div style="font-size:.8rem;color:{{ $colors[$band] }}">{{ $group['score'] === null ? 'Not enough text to judge' : $labels[$band] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div style="font-size:.75rem;opacity:.65">
            {{ $report->word_count }} words · focus keyphrase: {{ $report->focus_keyphrase ?: 'none' }} · analysed {{ $report->analyzed_at?->diffForHumans() }} ·
            <a href="{{ $report->url }}" target="_blank" rel="noopener" style="text-decoration:underline">{{ $report->url }}</a>
        </div>

        @foreach ($groups as $key => $group)
            @php($checks = collect($report->checks[$key] ?? [])->sortBy(fn ($check) => $order[$check['status']])->values())
            @if ($checks->isNotEmpty())
                <div>
                    <div style="font-weight:600;font-size:.875rem;margin-bottom:.4rem">{{ $group['title'] }}</div>
                    <ul style="display:flex;flex-direction:column;gap:.45rem;margin:0;padding:0;list-style:none">
                        @foreach ($checks as $check)
                            <li style="display:flex;gap:.6rem;align-items:flex-start;font-size:.85rem;line-height:1.4">
                                <span style="margin-top:.3rem;width:.65rem;height:.65rem;border-radius:999px;flex-shrink:0;background:{{ $colors[$check['status']] }}" title="{{ $labels[$check['status']] }}"></span>
                                <span><strong>{{ $check['label'] }}:</strong> {{ $check['text'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    @endif
</div>

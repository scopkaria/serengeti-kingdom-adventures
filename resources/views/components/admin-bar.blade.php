@props(['edit' => null, 'manage' => null, 'report' => null, 'reportUrl' => null])

{{-- Rendered by AdminBarController for a signed-in admin only, then placed on the page by resources/js/admin-bar.js. --}}
<div class="admin-bar" id="admin-bar">
    <style>
        .admin-bar { position: sticky; top: 0; z-index: 70; display: flex; align-items: center; justify-content: space-between; gap: .75rem; height: 40px; padding: 0 1rem; background: #1d2327; color: #f0f0f1; font-size: 13px; line-height: 1; font-family: ui-sans-serif, system-ui, sans-serif; }
        .admin-bar a, .admin-bar button { color: #f0f0f1; text-decoration: none; display: inline-flex; align-items: center; gap: .35rem; background: none; border: 0; font-size: 13px; cursor: pointer; padding: 0; white-space: nowrap; }
        .admin-bar a:hover, .admin-bar button:hover { color: #72aee6; }
        .admin-bar svg { width: 16px; height: 16px; flex-shrink: 0; }
        .admin-bar-side { display: flex; align-items: center; gap: 1rem; min-width: 0; }
        .admin-bar-side.is-right { flex-shrink: 0; }
        .admin-bar-sep { opacity: .35; }
        .admin-bar-user { opacity: .75; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .admin-bar-edit { font-weight: 600; }
        .admin-bar-score { display: inline-flex; align-items: center; gap: .3rem; }
        .admin-bar-dot { width: 9px; height: 9px; border-radius: 999px; background: #8c8f94; }
        .admin-bar-dot.is-good { background: #00a32a; }
        .admin-bar-dot.is-ok { background: #dba617; }
        .admin-bar-dot.is-bad { background: #d63638; }
        body.has-admin-bar header.sticky { top: 40px; }
        @media (max-width: 760px) { .admin-bar-user, .admin-bar-manage, .admin-bar-scores-label { display: none; } }
        @media (max-width: 520px) { .admin-bar-seo { display: none; } }
    </style>

    <div class="admin-bar-side">
        <a href="{{ \Filament\Facades\Filament::getPanel('admin')->getUrl() }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M11.25 4.5a.75.75 0 0 1 .75-.75c4.97 0 9 4.03 9 9a.75.75 0 0 1-1.5 0c0-3.866-3.008-7.028-6.75-7.478v14.456A7.502 7.502 0 0 0 19.5 13.5a.75.75 0 0 1 1.5 0 9 9 0 0 1-18 0 .75.75 0 0 1 1.5 0 7.5 7.5 0 0 0 6.75 7.462V4.5Z" />
            </svg>
            Dashboard
        </a>
        <span class="admin-bar-sep">|</span>
        <span class="admin-bar-user">{{ auth('web')->user()->name }}</span>
    </div>

    <div class="admin-bar-side is-right">
        @if ($report)
            <a href="{{ $reportUrl }}" class="admin-bar-seo" title="SEO and readability of this page ({{ strtoupper($report->locale) }}), analysed {{ $report->analyzed_at?->diffForHumans() }}">
                <span class="admin-bar-score"><span class="admin-bar-dot is-{{ \App\Models\SeoReport::band($report->seo_score) }}"></span><span class="admin-bar-scores-label">SEO</span> {{ $report->seo_score ?? '–' }}</span>
                <span class="admin-bar-score"><span class="admin-bar-dot is-{{ \App\Models\SeoReport::band($report->readability_score) }}"></span><span class="admin-bar-scores-label">Readability</span> {{ $report->readability_score ?? '–' }}</span>
            </a>
            <span class="admin-bar-sep admin-bar-seo">|</span>
        @endif
        @if ($manage)
            <a href="{{ $manage['url'] }}" class="admin-bar-manage">{{ $manage['label'] }}</a>
            <span class="admin-bar-sep admin-bar-manage">|</span>
        @endif
        @if ($edit)
            <a href="{{ $edit['url'] }}" class="admin-bar-edit">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M21.731 2.269a2.625 2.625 0 0 0-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 0 0 0-3.712ZM19.513 8.199l-3.712-3.712-8.4 8.4a5.25 5.25 0 0 0-1.32 2.214l-.8 2.685a.75.75 0 0 0 .933.933l2.685-.8a5.25 5.25 0 0 0 2.214-1.32l8.4-8.4Z" />
                    <path d="M5.25 5.25a3 3 0 0 0-3 3v10.5a3 3 0 0 0 3 3h10.5a3 3 0 0 0 3-3V13.5a.75.75 0 0 0-1.5 0v5.25a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5V8.25a1.5 1.5 0 0 1 1.5-1.5h5.25a.75.75 0 0 0 0-1.5H5.25Z" />
                </svg>
                {{ $edit['label'] }}
            </a>
            <span class="admin-bar-sep">|</span>
        @endif
        <form method="POST" action="{{ route('filament.admin.auth.logout') }}">
            @csrf
            <button type="submit">Log Out</button>
        </form>
    </div>
</div>

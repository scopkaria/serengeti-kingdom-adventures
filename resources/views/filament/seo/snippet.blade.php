{{-- A preview of the page in Google's results, using the same title rules as resources/views/components/seo.blade.php. --}}
@php
    $siteName = config('app.name');
    $title = trim((string) $title) ?: $siteName;
    $fullTitle = str_contains($title, $siteName) || mb_strlen("{$title} | {$siteName}") > 60 ? $title : "{$title} | {$siteName}";
    $width = \App\Support\Seo\Text::titleWidth($fullTitle);
    $shownTitle = $fullTitle;

    // Google cuts titles at about 600px.
    while (\App\Support\Seo\Text::titleWidth($shownTitle.' …') > 600 && mb_strlen($shownTitle) > 1) {
        $shownTitle = mb_substr($shownTitle, 0, -1);
    }

    $shownTitle = $shownTitle === $fullTitle ? $fullTitle : rtrim($shownTitle).' …';
    $description = trim(preg_replace('/\s+/', ' ', strip_tags((string) $description)));
    $shownDescription = \Illuminate\Support\Str::limit($description, 156, ' …', preserveWords: true);
    $descriptionLength = mb_strlen($description);
    $titleColor = $width > 600 ? '#dc2626' : ($width < 300 ? '#d97706' : '#16a34a');
    $descriptionColor = $descriptionLength === 0 || $descriptionLength > 170 ? '#dc2626' : ($descriptionLength < 120 || $descriptionLength > 156 ? '#d97706' : '#16a34a');
@endphp

<div style="display:flex;flex-direction:column;gap:.5rem">
    <div style="font-size:.8rem;font-weight:600;opacity:.8">Google preview</div>
    <div style="max-width:600px;padding:1rem 1.1rem;border-radius:.75rem;background:#fff;border:1px solid #e5e7eb;font-family:Arial,sans-serif">
        <div style="font-size:12px;color:#4d5156;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $url }}</div>
        <div style="font-size:20px;line-height:1.3;color:#1a0dab;margin-top:2px">{{ $shownTitle }}</div>
        <div style="font-size:14px;line-height:1.58;color:#4d5156;margin-top:3px">{{ $shownDescription ?: 'No meta description: Google will choose text from the page.' }}</div>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:1rem;font-size:.75rem">
        <span style="color:{{ $titleColor }}">Title: {{ mb_strlen($fullTitle) }} characters, {{ (int) round($width) }} of 600px</span>
        <span style="color:{{ $descriptionColor }}">Description: {{ $descriptionLength }} characters (120–156 is best)</span>
    </div>
</div>

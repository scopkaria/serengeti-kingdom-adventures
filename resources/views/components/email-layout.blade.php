@props([
    'title' => null,
    'preheader' => null,
    'heroImage' => null,
    'heading' => null,
    'buttonText' => null,
    'buttonUrl' => null,
    'unsubscribeUrl' => null,
    'reason' => null,
])

@php
    // Every email to a client or subscriber: the site's fonts (Cormorant Garamond and Montserrat, with
    // Georgia and Helvetica where a mail app blocks web fonts), colours, logo and contacts.
    $logoUrl = \App\Models\Setting::logoUrl();
    $email = \App\Models\Setting::get('contact_email', 'info@serengetikingdomadventures.com');
    $address = \App\Models\Setting::get('address', __('Arusha, Tanzania'));
    $phone = \App\Support\ContactNumbers::all()[0]['number'] ?? null;
    $whatsappUrl = \App\Support\ContactNumbers::whatsappUrl();
    $socials = collect(\App\Support\SocialLinks::all())->mapWithKeys(fn (array $link) => [$link['label'] => $link['url']]);
    $serif = "'Cormorant Garamond',Georgia,'Times New Roman',serif";
    $sans = "'Montserrat',Helvetica,Arial,sans-serif";
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $title ?? $heading }}</title>
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=montserrat:400,600|cormorant-garamond:400,400i,600&display=swap">
    <style>
        body { margin: 0; padding: 0; }
        a { color: #a5522a; }
        .es-body p { margin: 0 0 16px; }
        .es-body h2, .es-body h3 { font-family: {!! $serif !!}; font-weight: 600; color: #2a1609; margin: 24px 0 10px; }
        .es-body img { max-width: 100%; height: auto; }
        @media (max-width: 620px) {
            .es-pad { padding-left: 24px !important; padding-right: 24px !important; }
            .es-heading { font-size: 26px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#fbf6f1;font-family:{!! $sans !!};color:#2a1609;">
    @if ($preheader)
        <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;&#8199;&#847;</div>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fbf6f1;">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;">
                    {{-- Logo --}}
                    <tr>
                        <td align="center" style="padding:28px 24px 24px;background:#ffffff;border-bottom:1px solid #f3e6da;">
                            <a href="{{ route('home', ['locale' => app()->getLocale()]) }}" style="text-decoration:none;">
                                @if ($logoUrl)
                                    <img src="{{ $logoUrl }}" alt="Serengeti Kingdom Adventures" height="64" style="display:block;height:64px;width:auto;border:0;margin:0 auto;">
                                @else
                                    <span style="font-family:{!! $serif !!};font-size:22px;letter-spacing:3px;text-transform:uppercase;color:#2a1609;">Serengeti Kingdom Adventures</span>
                                @endif
                            </a>
                        </td>
                    </tr>

                    @if ($heroImage)
                        <tr>
                            <td>
                                <img src="{{ $heroImage }}" alt="" width="600" style="display:block;width:100%;height:auto;border:0;">
                            </td>
                        </tr>
                    @endif

                    {{-- Message --}}
                    <tr>
                        <td class="es-pad es-body" style="padding:36px 48px 8px;font-size:16px;line-height:1.65;color:#2e1f15;">
                            @if ($heading)
                                <h1 class="es-heading" style="margin:0 0 20px;font-family:{!! $serif !!};font-size:30px;line-height:1.2;font-weight:600;color:#2a1609;">{{ $heading }}</h1>
                            @endif

                            {{ $slot }}
                        </td>
                    </tr>

                    @if ($buttonText && $buttonUrl)
                        <tr>
                            <td align="center" class="es-pad" style="padding:16px 48px 36px;">
                                <a href="{{ $buttonUrl }}" style="display:inline-block;background:#a5522a;color:#ffffff;text-decoration:none;font-family:{!! $sans !!};font-size:13px;font-weight:600;letter-spacing:2px;text-transform:uppercase;padding:16px 34px;border-radius:999px;">{{ $buttonText }}</a>
                            </td>
                        </tr>
                    @endif

                    @isset($after)
                        <tr>
                            <td class="es-pad" style="padding:0 48px 32px;font-size:14px;line-height:1.6;color:#6e5444;">{{ $after }}</td>
                        </tr>
                    @endisset

                    {{-- Signature --}}
                    <tr>
                        <td class="es-pad" style="padding:8px 48px 36px;">
                            <p style="margin:0;font-family:{!! $serif !!};font-size:18px;font-style:italic;color:#a5522a;">{{ __('“Extraordinary Tanzania, Perfectly Curated.”') }}</p>
                        </td>
                    </tr>

                    {{-- Contacts --}}
                    <tr>
                        <td class="es-pad" style="padding:28px 48px;background:#2a1609;color:#d9c3ad;font-size:13px;line-height:1.7;">
                            <p style="margin:0 0 6px;font-family:{!! $serif !!};font-size:17px;color:#ffffff;">Serengeti Kingdom Adventures Ltd</p>
                            <p style="margin:0 0 12px;">
                                {{ $address }}<br>
                                @if ($phone){{ $phone }} &middot; @endif<a href="mailto:{{ $email }}" style="color:#dca47f;">{{ $email }}</a><br>
                                <a href="{{ $whatsappUrl }}" style="color:#dca47f;">{{ __('WhatsApp Us') }}</a>
                                @foreach ($socials as $label => $url)
                                    &middot; <a href="{{ $url }}" style="color:#dca47f;">{{ $label }}</a>
                                @endforeach
                            </p>
                            @if ($reason || $unsubscribeUrl)
                                <p style="margin:0;font-size:12px;color:#8f7564;">
                                    @if ($reason){{ $reason }} @endif
                                    @if ($unsubscribeUrl)
                                        <a href="{{ $unsubscribeUrl }}" style="color:#cf8455;">{{ __('Unsubscribe') }}</a>
                                    @endif
                                </p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

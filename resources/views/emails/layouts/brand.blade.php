@php
    $siteName = brand()->siteName();
    $rawHeaderBg = strtoupper(brand()->emailHeaderBg());
    $rawAccent = strtoupper(brand()->emailAccentColor());
    $headerBg = $rawHeaderBg === '#17171A' ? '#160E4B' : $rawHeaderBg;
    $headerText = brand()->emailHeaderText();
    $accent = in_array($rawAccent, ['#F26B1D', '#A26831', '#3BB77E'], true) ? '#F82BA9' : $rawAccent;
    $accentSoft = '#FEEDF7';
    $headerIsDark = brand()->isDarkColor($headerBg);
    $badgeBg = $accent;
    $badgeText = '#FFFFFF';

    $celouraPng = public_path('assets/img/branding/logo.png');
    $logoPath = is_file($celouraPng) ? $celouraPng : brand()->emailLogoPath();
    $logoSrc = null;
    if ($logoPath && isset($message) && method_exists($message, 'embed')) {
        try {
            $logoSrc = $message->embed($logoPath);
        } catch (\Throwable) {
            $logoSrc = is_file($celouraPng) ? asset('assets/img/branding/logo.png') : brand()->emailLogoUrl();
        }
    } elseif ($logoPath) {
        $logoSrc = is_file($celouraPng) ? asset('assets/img/branding/logo.png') : brand()->emailLogoUrl();
    }

    $supportConfig = $config ?? null;
    if (! $supportConfig) {
        try {
            $supportConfig = \App\Models\Configuration::first();
        } catch (\Throwable) {
            $supportConfig = null;
        }
    }

    $fontFamily = "'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $siteName)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body, table, td, p, a, h1, h2, h3, h4 {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
        }
        @media only screen and (max-width: 600px) {
            .em-shell { padding: 14px 8px !important; }
            .em-pad { padding: 20px 18px !important; }
            .em-head-pad { padding: 18px !important; }
            .em-stack { display: block !important; width: 100% !important; padding-right: 0 !important; padding-left: 0 !important; }
            .em-stack-gap { padding-bottom: 10px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#FFF5FB;color:#160E4B;-webkit-font-smoothing:antialiased;font-family:{{ $fontFamily }};">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#FFF5FB;">
        <tr>
            <td align="center" class="em-shell" style="padding:36px 14px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;margin:0 auto;background-color:#FFFFFF;border:1px solid #F6D8EC;border-top:0;border-radius:18px;overflow:hidden;box-shadow:0 12px 32px rgba(22,14,75,0.06);">

                    {{-- Brand Header --}}
                    <tr>
                        <td class="em-head-pad" style="background-color:{{ $headerBg }};color:{{ $headerText }};padding:22px 28px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td valign="middle">
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                            <tr>
                                                @if ($logoSrc)
                                                    <td valign="middle" style="padding-right:12px;">
                                                        <img src="{{ $logoSrc }}" alt="{{ $siteName }}" height="46" style="display:block;max-height:46px;width:auto;border:0;">
                                                    </td>
                                                @endif
                                                <td valign="middle">
                                                    <div style="font-size:17px;font-weight:700;letter-spacing:0.01em;color:{{ $headerText }};line-height:1.2;">{{ $siteName }}</div>
                                                    <div style="font-size:10.5px;font-weight:500;letter-spacing:0.12em;text-transform:uppercase;color:#FF9CD8;margin-top:2px;">Beauty &bull; Style &bull; Everyday Luxury</div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    @hasSection('badge')
                                        <td align="right" valign="middle">
                                            <span style="display:inline-block;padding:5px 13px;border-radius:999px;background-color:{{ $badgeBg }};color:{{ $badgeText }};font-size:11px;font-weight:600;letter-spacing:0.05em;text-transform:uppercase;white-space:nowrap;">
                                                @yield('badge')
                                            </span>
                                        </td>
                                    @endif
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Optional Hero Title Strip --}}
                    @hasSection('hero_title')
                        <tr>
                            <td class="em-pad" style="padding:26px 28px 18px;border-bottom:1px solid #F6E9F2;">
                                <h1 style="margin:0 0 6px;font-size:21px;font-weight:600;line-height:1.3;color:#160E4B;">
                                    @yield('hero_title')
                                </h1>
                                @hasSection('hero_subtitle')
                                    <p style="margin:0;font-size:14px;line-height:1.55;color:#6B7280;">
                                        @yield('hero_subtitle')
                                    </p>
                                @endif
                            </td>
                        </tr>
                    @endif

                    {{-- Main Body --}}
                    <tr>
                        <td class="em-pad" style="padding:26px 28px;font-size:14.5px;line-height:1.65;color:#3F3F46;">
                            @yield('content')
                        </td>
                    </tr>

                    {{-- Support & Copyright Footer --}}
                    <tr>
                        <td class="em-pad" style="padding:22px 28px;background-color:{{ $accentSoft }};border-top:1px solid #F6D8EC;text-align:center;">
                            @if ($supportConfig && ($supportConfig->support_email || $supportConfig->support_phone))
                                <p style="margin:0 0 10px;font-size:12.5px;color:#52525B;">
                                    @if ($supportConfig->support_email)
                                        <a href="mailto:{{ $supportConfig->support_email }}" style="color:{{ $accent }};text-decoration:none;font-weight:600;">Email Support</a>
                                    @endif
                                    @if ($supportConfig->support_email && $supportConfig->support_phone)
                                        <span style="color:#E2B8D3;padding:0 8px;">|</span>
                                    @endif
                                    @if ($supportConfig->support_phone)
                                        <a href="tel:{{ $supportConfig->support_phone }}" style="color:{{ $accent }};text-decoration:none;font-weight:600;">Phone Support</a>
                                    @endif
                                    <span style="color:#E2B8D3;padding:0 8px;">|</span>
                                    <a href="{{ $supportConfig->support_help_center ?: route('contact') }}" style="color:{{ $accent }};text-decoration:none;font-weight:600;">Help Center</a>
                                </p>
                            @endif

                            @hasSection('footer_note')
                                <p style="margin:0 0 8px;font-size:12px;line-height:1.5;color:#6B7280;">
                                    @yield('footer_note')
                                </p>
                            @endif

                            <p style="margin:0;font-size:11.5px;color:#6B7280;">
                                &copy; {{ now()->year }} {{ $siteName }}. All rights reserved.
                            </p>
                            <p style="margin:6px 0 0;font-size:11px;color:#8892A6;">
                                @include('layouts.partials.credit')
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>

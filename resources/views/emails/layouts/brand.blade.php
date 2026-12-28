@php
    $siteName = brand()->siteName();
    $headerBg = brand()->emailHeaderBg();
    $headerText = brand()->emailHeaderText();
    $accent = brand()->emailAccentColor();
    $accentSoft = brand()->mixWithWhite($accent, 0.14);
    $headerIsDark = brand()->isDarkColor($headerBg);
    $badgeBg = $headerIsDark ? brand()->rgba($accent, 0.22) : $accentSoft;
    $badgeText = $headerIsDark ? '#FFFFFF' : $accent;

    $logoPath = brand()->emailLogoPath();
    $logoSrc = null;
    if ($logoPath && isset($message) && method_exists($message, 'embed')) {
        try {
            $logoSrc = $message->embed($logoPath);
        } catch (\Throwable) {
            $logoSrc = brand()->emailLogoUrl();
        }
    } elseif ($logoPath) {
        $logoSrc = brand()->emailLogoUrl();
    }

    $supportConfig = $config ?? null;
    if (! $supportConfig) {
        try {
            $supportConfig = \App\Models\Configuration::first();
        } catch (\Throwable) {
            $supportConfig = null;
        }
    }

    $fontFamily = "'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $siteName)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body, table, td, p, a, h1, h2, h3, h4 {
            font-family: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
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
<body style="margin:0;padding:0;background-color:#F7F7F8;color:#17171A;-webkit-font-smoothing:antialiased;font-family:{{ $fontFamily }};">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F7F7F8;">
        <tr>
            <td align="center" class="em-shell" style="padding:32px 14px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;margin:0 auto;background-color:#FFFFFF;border:1px solid #EBEBED;border-radius:16px;overflow:hidden;">

                    {{-- Brand Header --}}
                    <tr>
                        <td class="em-head-pad" style="background-color:{{ $headerBg }};color:{{ $headerText }};padding:22px 28px;border-bottom:1px solid {{ $headerIsDark ? 'rgba(255,255,255,0.08)' : '#EBEBED' }};">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td valign="middle">
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                            <tr>
                                                @if ($logoSrc)
                                                    <td valign="middle" style="padding-right:10px;">
                                                        <img src="{{ $logoSrc }}" alt="{{ $siteName }}" height="32" style="display:block;max-height:32px;width:auto;border:0;">
                                                    </td>
                                                @endif
                                                <td valign="middle" style="font-size:17px;font-weight:600;letter-spacing:-0.02em;color:{{ $headerText }};">
                                                    {{ $siteName }}
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    @hasSection('badge')
                                        <td align="right" valign="middle">
                                            <span style="display:inline-block;padding:4px 11px;border-radius:999px;background-color:{{ $badgeBg }};color:{{ $badgeText }};font-size:11px;font-weight:600;letter-spacing:0.03em;text-transform:uppercase;white-space:nowrap;">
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
                            <td class="em-pad" style="padding:26px 28px 18px;border-bottom:1px solid #F1F1F3;">
                                <h1 style="margin:0 0 6px;font-size:22px;font-weight:600;line-height:1.25;letter-spacing:-0.025em;color:#17171A;">
                                    @yield('hero_title')
                                </h1>
                                @hasSection('hero_subtitle')
                                    <p style="margin:0;font-size:14px;line-height:1.5;color:#6B6B73;">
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
                        <td class="em-pad" style="padding:20px 28px;background-color:#FAFAFA;border-top:1px solid #EBEBED;text-align:center;">
                            @if ($supportConfig && ($supportConfig->support_email || $supportConfig->support_phone))
                                <p style="margin:0 0 10px;font-size:12.5px;color:#52525B;">
                                    @if ($supportConfig->support_email)
                                        <a href="mailto:{{ $supportConfig->support_email }}" style="color:{{ $accent }};text-decoration:none;font-weight:500;">Email Support</a>
                                    @endif
                                    @if ($supportConfig->support_email && $supportConfig->support_phone)
                                        <span style="color:#D4D4D8;padding:0 8px;">|</span>
                                    @endif
                                    @if ($supportConfig->support_phone)
                                        <a href="tel:{{ $supportConfig->support_phone }}" style="color:{{ $accent }};text-decoration:none;font-weight:500;">Phone Support</a>
                                    @endif
                                    <span style="color:#D4D4D8;padding:0 8px;">|</span>
                                    <a href="{{ $supportConfig->support_help_center ?: route('contact') }}" style="color:{{ $accent }};text-decoration:none;font-weight:500;">Help Center</a>
                                </p>
                            @endif

                            @hasSection('footer_note')
                                <p style="margin:0 0 8px;font-size:12px;line-height:1.5;color:#71717A;">
                                    @yield('footer_note')
                                </p>
                            @endif

                            <p style="margin:0;font-size:11.5px;color:#8E8E93;">
                                © {{ now()->year }} {{ $siteName }}. All rights reserved.
                            </p>
                            <p style="margin:6px 0 0;font-size:11px;color:#A1A1AA;">
                                Developed by <a href="https://www.fiveneurals.com/" target="_blank" rel="noopener" style="color:{{ $accent }};text-decoration:none;font-weight:600;">FiveNeurals</a>
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>

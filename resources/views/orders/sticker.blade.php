@php
    $info = $order->customerInfo;
    $siteName = strtoupper(brand()->siteName());
    $logoUrl = brand()->logoUrl();
    $customerName = $order->customerName();
    $customerPhone = $info?->phone ?: '—';
    $addressParts = array_filter([
        $info?->address,
        trim(($info?->city ?? '') . ($info?->state ? ', ' . $info->state : '') . ($info?->zip ? ' ' . $info->zip : '')),
        $info?->countryName(),
    ]);
    $fullAddress = implode(', ', $addressParts) ?: '—';
    $storePhone = trim((string) ($config?->whatsapp_number ?: $config?->support_phone ?: '074 069 7024'));
    $socialHandle = '@celoura.rc';
    if ($config?->instagram_url && preg_match('~instagram\.com/([^/?#]+)~i', $config->instagram_url, $m)) {
        $socialHandle = '@' . ltrim($m[1], '@');
    }
    $websiteUrl = trim((string) ($config?->website_url ?? '')) ?: url('/');
    $websiteHost = preg_replace('~^https?://(www\.)?~i', '', rtrim($websiteUrl, '/'));
    $isCod = $order->payment_option === 'cash_on_delivery' && ! $order->isPaid();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Shipping Sticker — {{ $order->orderNumber() }} | {{ brand()->siteName() }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/branding/favicon.png') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Dancing+Script:wght@600;700&family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px 16px 48px;
            background: #f1f3f7;
            font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #111111;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        /* Toolbar */
        .stk-toolbar {
            width: 100%;
            max-width: 820px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 10px 14px;
            margin-bottom: 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        }
        .stk-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .stk-btn {
            appearance: none;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #1f2937;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 600;
            padding: 7px 12px;
            border-radius: 9px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease;
        }
        .stk-btn:hover { background: #f9fafb; border-color: #9ca3af; }
        .stk-btn.is-active {
            background: #160E4B;
            border-color: #160E4B;
            color: #ffffff;
        }
        .stk-btn.is-primary {
            background: #F82BA9;
            border-color: #F82BA9;
            color: #ffffff;
        }
        .stk-btn.is-primary:hover { background: #d61b8e; border-color: #d61b8e; }
        .stk-select {
            border: 1px solid #d1d5db;
            border-radius: 9px;
            padding: 7px 10px;
            font-size: 12.5px;
            font-weight: 600;
            font-family: inherit;
            color: #1f2937;
            background: #ffffff;
        }

        /* Stage */
        .stk-stage {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
        }

        /* Sticker Base (600x600 ultra-crisp print canvas) */
        .stk-canvas {
            --ink: #0f0f12;
            --muted: #3f4654;
            --accent: #111111;
            --pill-bg: #111111;
            --pill-text: #ffffff;
            --field-bg: #fafafa;
            --field-border: #1e1e24;
            --card-bg: #f6f7f9;
            --card-border: #d4d7de;
            --icon-bg: #111111;
            --icon-fg: #ffffff;
            --outer-border: #111111;
            --bg: #ffffff;

            width: 600px;
            height: 600px;
            background: var(--bg);
            color: var(--ink);
            border: 4.5px solid var(--outer-border);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 22px 54px rgba(15, 23, 42, 0.16);
            overflow: hidden;
        }

        /* Theme: Celoura Pink Luxury */
        .stk-canvas.is-pink {
            --ink: #160E4B;
            --muted: #4b5563;
            --accent: #F82BA9;
            --pill-bg: #F82BA9;
            --pill-text: #ffffff;
            --field-bg: #FFF9FC;
            --field-border: #F497CD;
            --card-bg: #FFF2F9;
            --card-border: #F8C4E2;
            --icon-bg: #F82BA9;
            --icon-fg: #ffffff;
            --outer-border: #F82BA9;
            --bg: radial-gradient(circle at 50% 0%, #FFF7FC 0%, #FFFFFF 48%, #FFF9FC 100%);
        }

        /* Shape: Circle */
        .stk-canvas.is-circle {
            border-radius: 50%;
            padding: 28px 60px 38px;
        }
        .stk-canvas.is-circle::before {
            content: '';
            position: absolute;
            inset: 7px;
            border-radius: 50%;
            border: 1.5px solid var(--outer-border);
            opacity: 0.32;
            pointer-events: none;
        }
        .stk-canvas.is-circle .stk-head {
            padding-inline: 28px;
        }
        .stk-canvas.is-circle .stk-contact-card {
            margin-inline: 10px;
        }
        .stk-canvas.is-circle .stk-handling {
            max-width: 286px;
        }
        .stk-canvas.is-circle .stk-h-box {
            width: 34px;
            height: 34px;
        }
        .stk-canvas.is-circle .stk-h-box svg {
            width: 21px;
            height: 21px;
        }
        .stk-canvas.is-circle .stk-h-item {
            padding: 0 3px;
        }
        .stk-canvas.is-circle .stk-h-label {
            font-size: 7.4px;
        }

        /* Shape: Square */
        .stk-canvas.is-square {
            border-radius: 22px;
            padding: 22px 28px 20px;
        }
        .stk-canvas.is-square::before {
            content: '';
            position: absolute;
            inset: 7px;
            border-radius: 15px;
            border: 1.5px solid var(--outer-border);
            opacity: 0.28;
            pointer-events: none;
        }

        /* Brand Header */
        .stk-head {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            position: relative;
            z-index: 1;
        }
        .stk-logo-ring {
            width: 62px;
            height: 62px;
            border-radius: 50%;
            border: 2px solid var(--outer-border);
            background: #ffffff;
            padding: 3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .stk-logo {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: contain;
        }
        .stk-brand-text {
            text-align: center;
            line-height: 1.12;
        }
        .stk-crown {
            color: var(--accent);
            line-height: 1;
            margin-bottom: 1px;
        }
        .stk-brand-name {
            font-family: 'Cinzel', Georgia, serif;
            font-size: 29px;
            font-weight: 800;
            letter-spacing: 0.14em;
            color: var(--ink);
            margin: 0;
        }
        .stk-brand-sub {
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.2em;
            color: var(--muted);
            text-transform: uppercase;
            margin-top: 2px;
        }
        .stk-tagline-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            margin-top: 2px;
        }
        .stk-tagline-line {
            width: 24px;
            height: 1px;
            background: var(--accent);
            opacity: 0.45;
        }
        .stk-tagline {
            font-family: 'Dancing Script', cursive;
            font-size: 17px;
            font-weight: 700;
            color: var(--accent);
        }

        /* Order Fields */
        .stk-fields {
            display: flex;
            flex-direction: column;
            gap: 7px;
            position: relative;
            z-index: 1;
            margin-top: 4px;
        }
        .stk-field-row {
            display: grid;
            grid-template-columns: 24px 120px minmax(0, 1fr);
            align-items: center;
            gap: 7px;
        }
        .stk-canvas.is-square .stk-field-row {
            grid-template-columns: 26px 136px minmax(0, 1fr);
        }
        .stk-field-ico {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--icon-bg);
            color: var(--icon-fg);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .stk-field-label {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--ink);
            white-space: nowrap;
        }
        .stk-field-box {
            min-height: 27px;
            padding: 4px 10px;
            border: 1.5px solid var(--field-border);
            border-radius: 8px;
            background: var(--field-bg);
            font-size: 12.5px;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.3;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            word-break: break-word;
        }
        .stk-field-box.is-address {
            min-height: 44px;
            align-items: flex-start;
            padding-top: 5px;
            padding-bottom: 5px;
            font-size: 12px;
            font-weight: 600;
        }
        .stk-cod-pill {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.04em;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--pill-bg);
            color: var(--pill-text);
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* Contact & Social Card */
        .stk-contact-card {
            background: var(--card-bg);
            border: 1.25px solid var(--card-border);
            border-radius: 14px;
            padding: 8px 14px 7px;
            text-align: center;
            position: relative;
            z-index: 1;
        }
        .stk-contact-top {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 4px 8px;
        }
        .stk-contact-title {
            font-family: 'Dancing Script', cursive;
            font-size: 18px;
            font-weight: 700;
            color: var(--ink);
            line-height: 1;
            margin: 0;
        }
        .stk-contact-desc {
            font-size: 10px;
            color: var(--muted);
            margin: 3px 0 0;
            line-height: 1.35;
        }
        .stk-phone-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: var(--pill-bg);
            color: var(--pill-text);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 11.5px;
            font-weight: 800;
            letter-spacing: 0.04em;
            padding: 3px 11px;
            border-radius: 999px;
            vertical-align: middle;
        }
        .stk-social-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 7px;
            padding-top: 6px;
            border-top: 1px dashed var(--card-border);
        }
        .stk-social-icons {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .stk-social-badge {
            width: 22px;
            height: 22px;
            border-radius: 6px;
            background: var(--ink);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .stk-social-sep {
            width: 1px;
            height: 22px;
            background: var(--card-border);
        }
        .stk-social-text {
            text-align: left;
            line-height: 1.18;
            font-size: 10px;
        }
        .stk-social-text strong {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: var(--ink);
        }
        .stk-social-text span {
            color: var(--muted);
            font-size: 9px;
        }
        .stk-contact-layout {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .stk-contact-main {
            flex: 1 1 auto;
            min-width: 0;
        }
        .stk-qr-card {
            flex: 0 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 4px;
            border-radius: 8px;
            background: #ffffff;
            border: 1.4px solid var(--card-border);
            text-align: center;
        }
        .stk-qr-box {
            width: 54px;
            height: 54px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .stk-qr-box img,
        .stk-qr-box canvas {
            width: 54px !important;
            height: 54px !important;
            display: block;
        }
        .stk-qr-label {
            font-size: 7.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--ink);
            margin-top: 3px;
            line-height: 1.1;
            max-width: 68px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Thank You */
        .stk-thanks {
            text-align: center;
            position: relative;
            z-index: 1;
            line-height: 1.1;
            margin: 1px 0;
        }
        .stk-thanks-script {
            font-family: 'Dancing Script', cursive;
            font-size: 27px;
            font-weight: 700;
            color: var(--accent);
            margin: 0;
        }
        .stk-thanks-sub {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: var(--ink);
            margin-top: 1px;
        }

        /* Mandatory 4 Handling Icons */
        .stk-handling {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            align-items: start;
            width: 100%;
            max-width: 460px;
            margin: 2px auto 0;
            position: relative;
            z-index: 1;
        }
        .stk-h-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 0 6px;
            position: relative;
        }
        .stk-h-item + .stk-h-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 4px;
            bottom: 4px;
            width: 1px;
            background: rgba(17, 17, 17, 0.3);
        }
        .stk-h-box {
            width: 38px;
            height: 38px;
            border: 1.8px solid var(--ink);
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 4px;
            color: var(--ink);
            background: #ffffff;
        }
        .stk-h-label {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 8px;
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: var(--ink);
        }

        /* Print styles */
        @page {
            margin: 8mm;
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                min-height: auto !important;
            }
            .no-print { display: none !important; }
            .stk-stage { padding: 0 !important; }
            .stk-canvas {
                box-shadow: none !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    <div class="stk-toolbar no-print">
        <div class="stk-group">
            <a href="{{ route('orders.show', $order->order_uuid) }}" class="stk-btn">&larr; Back to Order</a>
            <button type="button" class="stk-btn {{ $shape === 'circle' ? 'is-active' : '' }}" data-shape="circle">● Circle</button>
            <button type="button" class="stk-btn {{ $shape === 'square' ? 'is-active' : '' }}" data-shape="square">■ Square</button>
        </div>

        <div class="stk-group">
            <button type="button" class="stk-btn {{ $theme === 'bw' ? 'is-active' : '' }}" data-theme="bw">Classic B&amp;W</button>
            <button type="button" class="stk-btn {{ $theme === 'pink' ? 'is-active' : '' }}" data-theme="pink">Celoura Pink</button>
            <select class="stk-select" id="stkSizeSelect" aria-label="Print size">
                <option value="100mm">100 × 100 mm</option>
                <option value="120mm" selected>120 × 120 mm</option>
                <option value="140mm">140 × 140 mm</option>
            </select>
        </div>

        <div class="stk-group">
            <button type="button" class="stk-btn is-primary" id="stkDownloadPng">Download PNG</button>
            <button type="button" class="stk-btn" onclick="window.print()">Print / Save PDF</button>
        </div>
    </div>

    <div class="stk-stage">
        <div class="stk-canvas {{ $shape === 'square' ? 'is-square' : 'is-circle' }} {{ $theme === 'pink' ? 'is-pink' : '' }}" id="stickerCanvas">
            {{-- Brand Header --}}
            <div class="stk-head">
                <span class="stk-logo-ring">
                    <img src="{{ $logoUrl }}" alt="{{ brand()->siteName() }}" class="stk-logo" crossorigin="anonymous" />
                </span>
                <div class="stk-brand-text">
                    <div class="stk-crown" aria-hidden="true">
                        <svg viewBox="0 0 24 14" width="20" height="11" fill="currentColor"><path d="M2 12L0 3l6 4 6-6 6 6 6-4-2 9H2zm0 2h20v-1.2H2V14z"/></svg>
                    </div>
                    <h1 class="stk-brand-name">{{ $siteName }}</h1>
                    <div class="stk-brand-sub">Beauty &bull; Style &bull; Everyday Luxury</div>
                    <div class="stk-tagline-wrap">
                        <span class="stk-tagline-line" aria-hidden="true"></span>
                        <span class="stk-tagline">You Deserve to Shine. &hearts;</span>
                        <span class="stk-tagline-line" aria-hidden="true"></span>
                    </div>
                </div>
            </div>

            {{-- Pre-filled Order Fields --}}
            <div class="stk-fields">
                <div class="stk-field-row">
                    <span class="stk-field-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
                    </span>
                    <span class="stk-field-label">{{ $order->isGift() ? 'Recipient Name :' : 'Customer Name :' }}</span>
                    <div class="stk-field-box">
                        <span>{{ $customerName }}</span>
                        @if ($order->isGift())
                            <span class="stk-cod-pill">{{ $order->gift_anonymous ? 'GIFT · ANONYMOUS' : 'GIFT' }}</span>
                        @elseif ($order->isStorePickup())
                            <span class="stk-cod-pill">PICKUP</span>
                        @endif
                    </div>
                </div>

                @if ($order->isGift() && ! $order->gift_anonymous && $order->giftSenderName() !== '')
                    <div class="stk-field-row">
                        <span class="stk-field-ico" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor"><path d="M20 7h-2.2A3 3 0 0015 3c-1.3 0-2.4.8-3 2-.6-1.2-1.7-2-3-2a3 3 0 00-2.8 4H4a2 2 0 00-2 2v3h9V9h2v3h9V9a2 2 0 00-2-2zM3 14v6a2 2 0 002 2h6v-8H3zm10 8h6a2 2 0 002-2v-6h-8v8z"/></svg>
                        </span>
                        <span class="stk-field-label">Gift From :</span>
                        <div class="stk-field-box">{{ $order->giftSenderName() }}</div>
                    </div>
                @endif

                <div class="stk-field-row">
                    <span class="stk-field-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"><path d="M12 2l9 4.5v11L12 22l-9-4.5v-11L12 2z"/><path d="M12 11l9-4.5M12 11v11M12 11L3 6.5"/></svg>
                    </span>
                    <span class="stk-field-label">Order Number :</span>
                    <div class="stk-field-box">
                        <span>{{ $order->orderNumber() }}</span>
                        @if ($isCod)
                            <span class="stk-cod-pill">COD {{ $order->money($order->total_amount) }}</span>
                        @elseif ($order->isPaid())
                            <span class="stk-cod-pill">PAID</span>
                        @endif
                    </div>
                </div>

                <div class="stk-field-row">
                    <span class="stk-field-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                    </span>
                    <span class="stk-field-label">Delivery Address :</span>
                    <div class="stk-field-box is-address">{{ $fullAddress }}</div>
                </div>

                <div class="stk-field-row">
                    <span class="stk-field-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor"><path d="M6.6 10.8a15.1 15.1 0 006.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg>
                    </span>
                    <span class="stk-field-label">Delivery Contact :</span>
                    <div class="stk-field-box">{{ $customerPhone }}</div>
                </div>
            </div>

            {{-- Contact, Social & Website QR Card --}}
            <div class="stk-contact-card">
                <div class="stk-contact-layout">
                    <div class="stk-contact-main">
                        <div class="stk-contact-top">
                            <p class="stk-contact-title">&hearts; Need to contact us?</p>
                            <span class="stk-phone-pill">
                                <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm4.8 13.7c-.2.6-1.2 1.1-1.7 1.2-.5.1-1.1.1-1.8-.1-.4-.1-1-.3-1.7-.6-3-1.3-4.9-4.3-5.1-4.5-.1-.2-1.2-1.6-1.2-3.1 0-1.5.8-2.2 1-2.5.3-.3.6-.4.8-.4h.6c.2 0 .5-.1.7.5.3.6.9 2.2 1 2.4.1.2.1.4 0 .6-.1.2-.2.3-.3.5-.1.2-.3.4-.4.5-.1.2-.3.3-.1.6.2.3.7 1.2 1.6 2 1.1 1 2 1.3 2.3 1.4.3.1.5.1.6-.1.2-.2.7-.8.9-1.1.2-.3.4-.2.7-.1.3.1 1.7.8 2 .9.3.1.5.2.6.3.1.1.1.7-.1 1.3z"/></svg>
                                {{ $storePhone }}
                            </span>
                        </div>
                        <div class="stk-contact-desc">Questions about your order or need any help? Message us anytime.</div>

                        <div class="stk-social-bar">
                            <div class="stk-social-icons" aria-hidden="true">
                                {{-- Instagram --}}
                                <span class="stk-social-badge">
                                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                                </span>
                                {{-- Facebook --}}
                                <span class="stk-social-badge">
                                    <svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/></svg>
                                </span>
                                {{-- TikTok --}}
                                <span class="stk-social-badge">
                                    <svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-5.2 1.74 2.89 2.89 0 012.31-4.64c.3 0 .59.04.88.13V9.4a6.33 6.33 0 00-1-.08A6.34 6.34 0 005 20.1a6.34 6.34 0 0010.86-4.43v-7a8.16 8.16 0 004.77 1.52v-3.4a4.85 4.85 0 01-1.04-.1z"/></svg>
                                </span>
                                {{-- WhatsApp --}}
                                <span class="stk-social-badge">
                                    <svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor"><path fill-rule="evenodd" clip-rule="evenodd" d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm4.8 13.7c-.2.6-1.2 1.1-1.7 1.2-.5.1-1.1.1-1.8-.1-.4-.1-1-.3-1.7-.6-3-1.3-4.9-4.3-5.1-4.5-.1-.2-1.2-1.6-1.2-3.1 0-1.5.8-2.2 1-2.5.3-.3.6-.4.8-.4h.6c.2 0 .5-.1.7.5.3.6.9 2.2 1 2.4.1.2.1.4 0 .6-.1.2-.2.3-.3.5-.1.2-.3.4-.4.5-.1.2-.3.3-.1.6.2.3.7 1.2 1.6 2 1.1 1 2 1.3 2.3 1.4.3.1.5.1.6-.1.2-.2.7-.8.9-1.1.2-.3.4-.2.7-.1.3.1 1.7.8 2 .9.3.1.5.2.6.3.1.1.1.7-.1 1.3z"/></svg>
                                </span>
                            </div>
                            <span class="stk-social-sep" aria-hidden="true"></span>
                            <div class="stk-social-text">
                                <span>Follow us on &hearts;</span>
                                <strong>{{ $socialHandle }}</strong>
                            </div>
                            <span class="stk-social-sep" aria-hidden="true"></span>
                            <div class="stk-social-text">
                                <strong>{{ $storePhone }}</strong>
                                <span>WhatsApp</span>
                            </div>
                        </div>
                    </div>

                    <div class="stk-qr-card" title="{{ $websiteUrl }}">
                        <div class="stk-qr-box" id="stkWebsiteQr" data-url="{{ $websiteUrl }}" aria-label="QR code for {{ $websiteHost }}"></div>
                        <span class="stk-qr-label">Scan to Shop</span>
                    </div>
                </div>
            </div>

            {{-- Thank You --}}
            <div class="stk-thanks">
                <p class="stk-thanks-script">&hearts; Thank You! &hearts;</p>
                <div class="stk-thanks-sub">For choosing {{ $siteName }} &bull; Your support means a lot to us!</div>
            </div>

            {{-- Mandatory 4 Parcel Handling Icons --}}
            <div class="stk-handling" aria-label="Parcel handling instructions">
                {{-- 1. Handle With Care (Fragile Glass) --}}
                <div class="stk-h-item">
                    <span class="stk-h-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="23" height="23" fill="currentColor">
                            <path d="M6.5 2.5h11l-.9 6.6A4.6 4.6 0 0112 13.3a4.6 4.6 0 01-4.6-4.2l-.9-6.6zm4.5 11.7h2V19h3.5v2.2h-9V19H11v-4.8z"/>
                            <path d="M12.4 2.8l-1.5 3.2 1.8 1.4-1.2 2.4" fill="none" stroke="#ffffff" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="stk-h-label">Handle<br>With Care</span>
                </div>

                {{-- 2. Keep Dry (Umbrella) --}}
                <div class="stk-h-item">
                    <span class="stk-h-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="23" height="23" fill="currentColor">
                            <path d="M12 2.8a1 1 0 011 1v.2c4.7.5 8.3 4.3 8.3 9.2h-8.3v5.2a2.9 2.9 0 01-5.8 0h1.9a1 1 0 102 0v-5.2H2.7c0-4.9 3.6-8.7 8.3-9.2v-.2a1 1 0 011-1z"/>
                        </svg>
                    </span>
                    <span class="stk-h-label">Keep<br>Dry</span>
                </div>

                {{-- 3. This Side Up (Double Up Arrows) --}}
                <div class="stk-h-item">
                    <span class="stk-h-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="23" height="23" fill="currentColor">
                            <path d="M7.8 3.5l-3.8 5h2.6v7h2.4v-7h2.6l-3.8-5zm8.4 0l-3.8 5H15v7h2.4v-7H20l-3.8-5zM4.5 17.6h15v2.6h-15v-2.6z"/>
                        </svg>
                    </span>
                    <span class="stk-h-label">This Side<br>Up</span>
                </div>

                {{-- 4. Do Not Drop (Hands Holding Box) --}}
                <div class="stk-h-item">
                    <span class="stk-h-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="23" height="23" fill="currentColor">
                            <path d="M12 2.8l4.5 2.4v4.7L12 12.2 7.5 9.9V5.2L12 2.8zm-7 6.8c.7-.3 1.5.1 1.7.8l1.2 4.2 2.5 1.6c.5.3.7 1 .4 1.6-.3.5-1 .7-1.6.4L6 16.1a1.5 1.5 0 01-.6-.8l-1.3-4.1c-.2-.7.2-1.4.9-1.6zm14 0c.7.2 1.1.9.9 1.6l-1.3 4.1c-.1.3-.3.6-.6.8l-3.2 2.1c-.6.3-1.3.1-1.6-.4-.3-.6-.1-1.3.4-1.6l2.5-1.6 1.2-4.2c.2-.7 1-1.1 1.7-.8z"/>
                        </svg>
                    </span>
                    <span class="stk-h-label">Do Not<br>Drop</span>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
        (function () {
            const canvas = document.getElementById('stickerCanvas');
            const qrTarget = document.getElementById('stkWebsiteQr');
            const renderQr = (isPink) => {
                if (!qrTarget || typeof window.QRCode !== 'function') return;
                qrTarget.innerHTML = '';
                new window.QRCode(qrTarget, {
                    text: qrTarget.dataset.url || window.location.origin,
                    width: 162,
                    height: 162,
                    colorDark: isPink ? '#160E4B' : '#111111',
                    colorLight: '#ffffff',
                    correctLevel: window.QRCode.CorrectLevel.M,
                });
            };
            renderQr(canvas.classList.contains('is-pink'));
            const shapeBtns = document.querySelectorAll('[data-shape]');
            const themeBtns = document.querySelectorAll('[data-theme]');
            const sizeSelect = document.getElementById('stkSizeSelect');
            const downloadBtn = document.getElementById('stkDownloadPng');
            const orderRef = @json(preg_replace('/[^A-Za-z0-9_-]/', '', $order->orderNumber()));
            let currentShape = @json($shape);

            const applyPrintSize = () => {
                const mm = sizeSelect?.value || '120mm';
                let styleTag = document.getElementById('stkDynamicPrintSize');
                if (!styleTag) {
                    styleTag = document.createElement('style');
                    styleTag.id = 'stkDynamicPrintSize';
                    document.head.appendChild(styleTag);
                }
                styleTag.textContent = `@media print { .stk-canvas { width: ${mm} !important; height: ${mm} !important; } }`;
            };

            shapeBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    currentShape = btn.dataset.shape;
                    canvas.classList.toggle('is-circle', currentShape === 'circle');
                    canvas.classList.toggle('is-square', currentShape === 'square');
                    shapeBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
                });
            });

            themeBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const isPink = btn.dataset.theme === 'pink';
                    canvas.classList.toggle('is-pink', isPink);
                    themeBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
                    renderQr(isPink);
                });
            });

            sizeSelect?.addEventListener('change', applyPrintSize);
            applyPrintSize();

            downloadBtn?.addEventListener('click', async () => {
                if (typeof window.html2canvas !== 'function') {
                    window.print();
                    return;
                }
                const origLabel = downloadBtn.textContent;
                downloadBtn.disabled = true;
                downloadBtn.textContent = 'Generating PNG...';

                try {
                    const rendered = await window.html2canvas(canvas, {
                        scale: 3,
                        backgroundColor: null,
                        useCORS: true,
                        logging: false,
                    });
                    const link = document.createElement('a');
                    link.download = `sticker-${currentShape}-${orderRef}.png`;
                    link.href = rendered.toDataURL('image/png');
                    link.click();
                } catch (e) {
                    window.print();
                } finally {
                    downloadBtn.disabled = false;
                    downloadBtn.textContent = origLabel;
                }
            });
        })();
    </script>
</body>
</html>

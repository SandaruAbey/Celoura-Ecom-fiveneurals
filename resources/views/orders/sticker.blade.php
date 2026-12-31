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
    if ($config?->instagram_url && preg_match('#instagram\.com/([^/?#]+)#i', $config->instagram_url, $m)) {
        $socialHandle = '@' . ltrim($m[1], '@');
    }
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
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Dancing+Script:wght@600;700&family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px 16px 48px;
            background: #f3f4f6;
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
            max-width: 780px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 12px 16px;
            margin-bottom: 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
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
            font-size: 13px;
            font-weight: 600;
            padding: 7px 12px;
            border-radius: 9px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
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
            font-size: 13px;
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
            padding: 12px;
        }

        /* Sticker Base (560x560 crisp design canvas) */
        .stk-canvas {
            --ink: #111111;
            --muted: #374151;
            --accent: #111111;
            --pill-bg: #111111;
            --pill-text: #ffffff;
            --field-bg: #ffffff;
            --field-border: #222222;
            --outer-border: #111111;
            --bg: #ffffff;

            width: 560px;
            height: 560px;
            background: var(--bg);
            color: var(--ink);
            border: 4px solid var(--outer-border);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.14);
            overflow: hidden;
        }

        /* Theme: Celoura Pink */
        .stk-canvas.is-pink {
            --ink: #160E4B;
            --muted: #4b5563;
            --accent: #F82BA9;
            --pill-bg: #F82BA9;
            --pill-text: #ffffff;
            --field-bg: #FFF7FB;
            --field-border: #F5A3D2;
            --outer-border: #F82BA9;
            --bg: #ffffff;
        }

        /* Shape: Circle */
        .stk-canvas.is-circle {
            border-radius: 50%;
            padding: 30px 58px 40px;
        }
        .stk-canvas.is-circle .stk-head {
            padding-inline: 22px;
        }
        .stk-canvas.is-circle .stk-handling {
            max-width: 252px;
        }
        .stk-canvas.is-circle .stk-h-box {
            width: 30px;
            height: 30px;
        }
        .stk-canvas.is-circle .stk-h-box svg {
            width: 19px;
            height: 19px;
        }
        .stk-canvas.is-circle .stk-h-item {
            padding: 0 3px;
        }
        .stk-canvas.is-circle .stk-h-label {
            font-size: 6.8px;
        }
        .stk-canvas.is-circle::after {
            content: '';
            position: absolute;
            inset: 6px;
            border-radius: 50%;
            border: 1.5px solid var(--outer-border);
            opacity: 0.25;
            pointer-events: none;
        }

        /* Shape: Square */
        .stk-canvas.is-square {
            border-radius: 20px;
            padding: 22px 28px 20px;
        }
        .stk-canvas.is-square::after {
            content: '';
            position: absolute;
            inset: 7px;
            border-radius: 13px;
            border: 1.5px solid var(--outer-border);
            opacity: 0.22;
            pointer-events: none;
        }

        /* Brand Header */
        .stk-head {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            position: relative;
            z-index: 1;
        }
        .stk-logo {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: contain;
            background: #ffffff;
            border: 1.5px solid rgba(17, 17, 17, 0.14);
            padding: 3px;
            flex-shrink: 0;
        }
        .stk-brand-text {
            text-align: center;
            line-height: 1.15;
        }
        .stk-brand-name {
            font-family: 'Cinzel', Georgia, serif;
            font-size: 27px;
            font-weight: 700;
            letter-spacing: 0.12em;
            color: var(--ink);
            margin: 0;
        }
        .stk-brand-sub {
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.18em;
            color: var(--muted);
            text-transform: uppercase;
            margin-top: 2px;
        }
        .stk-tagline {
            font-family: 'Dancing Script', cursive;
            font-size: 16.5px;
            font-weight: 600;
            color: var(--accent);
            margin-top: 1px;
        }
        .stk-heart-deco {
            font-size: 15px;
            color: var(--accent);
            opacity: 0.85;
            user-select: none;
        }

        /* Order Fields */
        .stk-fields {
            display: flex;
            flex-direction: column;
            gap: 6px;
            position: relative;
            z-index: 1;
            margin-top: 4px;
        }
        .stk-field-row {
            display: grid;
            grid-template-columns: 20px 118px minmax(0, 1fr);
            align-items: center;
            gap: 6px;
        }
        .stk-canvas.is-square .stk-field-row {
            grid-template-columns: 22px 132px minmax(0, 1fr);
        }
        .stk-field-ico {
            width: 18px;
            height: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--accent);
            flex-shrink: 0;
        }
        .stk-field-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--ink);
            white-space: nowrap;
        }
        .stk-field-box {
            min-height: 24px;
            padding: 3px 9px;
            border: 1.35px solid var(--field-border);
            border-radius: 7px;
            background: var(--field-bg);
            font-size: 11.5px;
            font-weight: 600;
            color: var(--ink);
            line-height: 1.3;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            word-break: break-word;
        }
        .stk-field-box.is-address {
            min-height: 40px;
            align-items: flex-start;
            padding-top: 4px;
            padding-bottom: 4px;
            font-size: 11px;
        }
        .stk-cod-pill {
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: 0.04em;
            padding: 1px 6px;
            border-radius: 999px;
            background: var(--pill-bg);
            color: var(--pill-text);
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* Contact & Social Strip */
        .stk-contact {
            text-align: center;
            position: relative;
            z-index: 1;
            margin-top: 2px;
        }
        .stk-contact-title {
            font-family: 'Dancing Script', cursive;
            font-size: 18px;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.1;
            margin: 0;
        }
        .stk-contact-desc {
            font-size: 9.8px;
            color: var(--muted);
            margin: 2px 0 5px;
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
            margin-top: 6px;
            padding-top: 5px;
            border-top: 1px dashed rgba(17, 17, 17, 0.16);
        }
        .stk-social-icons {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .stk-social-badge {
            width: 22px;
            height: 22px;
            border-radius: 5px;
            background: var(--ink);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .stk-canvas.is-pink .stk-social-badge {
            background: #160E4B;
        }
        .stk-social-sep {
            width: 1px;
            height: 22px;
            background: rgba(17, 17, 17, 0.25);
        }
        .stk-social-text {
            text-align: left;
            line-height: 1.18;
            font-size: 10px;
        }
        .stk-social-text strong {
            display: block;
            font-size: 10.5px;
            color: var(--ink);
        }
        .stk-social-text span {
            color: var(--muted);
            font-size: 9px;
        }

        /* Thank You */
        .stk-thanks {
            text-align: center;
            position: relative;
            z-index: 1;
            line-height: 1.1;
            margin: 2px 0;
        }
        .stk-thanks-script {
            font-family: 'Dancing Script', cursive;
            font-size: 25px;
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
            max-width: 340px;
            margin: 2px auto 0;
            position: relative;
            z-index: 1;
        }
        .stk-canvas.is-square .stk-handling {
            max-width: 440px;
        }
        .stk-h-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 0 5px;
            position: relative;
        }
        .stk-h-item + .stk-h-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 4px;
            bottom: 4px;
            width: 1px;
            background: rgba(17, 17, 17, 0.35);
        }
        .stk-h-box {
            width: 34px;
            height: 34px;
            border: 1.6px solid var(--ink);
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 3px;
            color: var(--ink);
            background: #ffffff;
        }
        .stk-h-label {
            font-size: 7.5px;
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
                <span class="stk-heart-deco" aria-hidden="true">&#9825;</span>
                <img src="{{ $logoUrl }}" alt="{{ brand()->siteName() }}" class="stk-logo" crossorigin="anonymous" />
                <div class="stk-brand-text">
                    <h1 class="stk-brand-name">{{ $siteName }}</h1>
                    <div class="stk-brand-sub">Beauty &bull; Style &bull; Everyday Luxury</div>
                    <div class="stk-tagline">You Deserve to Shine. &hearts;</div>
                </div>
                <span class="stk-heart-deco" aria-hidden="true">&#9825;</span>
            </div>

            {{-- Pre-filled Order Fields --}}
            <div class="stk-fields">
                <div class="stk-field-row">
                    <span class="stk-field-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
                    </span>
                    <span class="stk-field-label">Customer Name :</span>
                    <div class="stk-field-box">{{ $customerName }}</div>
                </div>

                <div class="stk-field-row">
                    <span class="stk-field-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M12 2l9 4.5v11L12 22l-9-4.5v-11L12 2z"/><path d="M12 11l9-4.5M12 11v11M12 11L3 6.5"/></svg>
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
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                    </span>
                    <span class="stk-field-label">Delivery Address :</span>
                    <div class="stk-field-box is-address">{{ $fullAddress }}</div>
                </div>

                <div class="stk-field-row">
                    <span class="stk-field-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M6.6 10.8a15.1 15.1 0 006.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg>
                    </span>
                    <span class="stk-field-label">For Delivery Contact :</span>
                    <div class="stk-field-box">{{ $customerPhone }}</div>
                </div>
            </div>

            {{-- Contact & Social Strip --}}
            <div class="stk-contact">
                <p class="stk-contact-title">&hearts; Need to contact us?</p>
                <div class="stk-contact-desc">
                    If you have any questions about your order or need any help, please contact us on
                    <span class="stk-phone-pill">{{ $storePhone }}</span>
                </div>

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
                        <span>WhatsApp Business</span>
                    </div>
                </div>
            </div>

            {{-- Thank You --}}
            <div class="stk-thanks">
                <p class="stk-thanks-script">&#9825; Thank You! &#9825;</p>
                <div class="stk-thanks-sub">For choosing {{ $siteName }} &hearts; &bull; Your support means a lot to us!</div>
            </div>

            {{-- Mandatory 4 Parcel Handling Icons --}}
            <div class="stk-handling" aria-label="Parcel handling instructions">
                {{-- 1. Handle With Care (Fragile Glass) --}}
                <div class="stk-h-item">
                    <span class="stk-h-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
                            <path d="M7 3h10l-.8 6.2A4.2 4.2 0 0112 13a4.2 4.2 0 01-4.2-3.8L7 3zm4.1 10.9h1.8V19H16v2H8v-2h3.1v-5.1z"/>
                            <path d="M12.2 3.2l-1.4 3 1.7 1.3-1.1 2.2" fill="none" stroke="#ffffff" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="stk-h-label">Handle<br>With Care</span>
                </div>

                {{-- 2. Keep Dry (Umbrella) --}}
                <div class="stk-h-item">
                    <span class="stk-h-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
                            <path d="M12 3a1 1 0 011 1v.1c4.5.5 8 4.2 8 8.9h-8v5.2a2.8 2.8 0 01-5.6 0h1.8a1 1 0 102 0V13H3c0-4.7 3.5-8.4 8-8.9V4a1 1 0 011-1z"/>
                        </svg>
                    </span>
                    <span class="stk-h-label">Keep<br>Dry</span>
                </div>

                {{-- 3. This Side Up (Double Up Arrows) --}}
                <div class="stk-h-item">
                    <span class="stk-h-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
                            <path d="M8 4l-3.5 4.5H7V15h2V8.5h2.5L8 4zm8 0l-3.5 4.5H15V15h2V8.5h2.5L16 4zM5 17.5h14V20H5v-2.5z"/>
                        </svg>
                    </span>
                    <span class="stk-h-label">This Side<br>Up</span>
                </div>

                {{-- 4. Do Not Drop (Hands Holding Box) --}}
                <div class="stk-h-item">
                    <span class="stk-h-box" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
                            <path d="M12 3.2l4.2 2.2v4.4L12 12l-4.2-2.2V5.4L12 3.2zm-6.8 6.4c.7-.3 1.5.1 1.7.8l1.2 4.1 2.4 1.6c.5.3.7 1 .4 1.5-.3.5-1 .7-1.5.4l-3.2-2.1a1.4 1.4 0 01-.6-.8l-1.2-4c-.2-.7.1-1.3.8-1.5zm13.6 0c.7.2 1 .8.8 1.5l-1.2 4c-.1.3-.3.6-.6.8L14.6 18c-.5.3-1.2.1-1.5-.4-.3-.5-.1-1.2.4-1.5l2.4-1.6 1.2-4.1c.2-.7 1-1.1 1.7-.8z"/>
                        </svg>
                    </span>
                    <span class="stk-h-label">Do Not<br>Drop</span>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
        (function () {
            const canvas = document.getElementById('stickerCanvas');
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

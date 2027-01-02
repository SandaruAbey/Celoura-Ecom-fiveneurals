@php
    $siteName = brand()->siteName();
    $headerBg = brand()->emailHeaderBg();
    $headerText = brand()->emailHeaderText();
    $accent = brand()->emailAccentColor();
    $logoSrc = brand()->storefrontLogoUrl();
    $documentNumber = $isReceipt ? $order->receiptNumber() : $order->invoiceNumber();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isReceipt ? 'Receipt' : 'Invoice' }} {{ $documentNumber }} — {{ $siteName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" />
    <style>
        * { box-sizing: border-box; }
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            padding: 32px 16px;
            background: #FFF5FB;
            color: #160E4B;
            font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .rcp-brand, .rcp-box h4, .rcp-table th, .rcp-totals .is-grand {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .rcp-toolbar, .rcp-card { width: 100%; }
        .rcp-toolbar {
            max-width: 720px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .rcp-btn {
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .rcp-btn-back { background: #FFFFFF; color: #160E4B; border: 1px solid #E5E7EB; }
        .rcp-btn-print { background: {{ $accent }}; color: #FFFFFF; }
        .rcp-card {
            display: flex;
            flex-direction: column;
            flex: 1 0 auto;
            overflow-wrap: anywhere;
            max-width: 720px;
            margin: 0 auto;
            background: #FFFFFF;
            border: 1px solid #F6D8EC;
            border-top: 0;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 14px 36px rgba(22, 14, 75, 0.07);
        }
        .rcp-head {
            background: {{ $headerBg }};
            color: {{ $headerText }};
            padding: 26px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .rcp-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .rcp-brand img { height: 54px; width: auto; }
        .rcp-badge {
            background: {{ $accent }};
            color: #FFFFFF;
            padding: 5px 14px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        .rcp-body { padding: 30px 32px; }
        .rcp-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }
        .rcp-box {
            background: #FAFAFC;
            border: 1px solid #F1E8F0;
            border-radius: 12px;
            padding: 16px;
            font-size: 13.5px;
            line-height: 1.6;
        }
        .rcp-box h4 {
            margin: 0 0 8px;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #757F95;
        }
        .rcp-box > div + div { margin-top: 6px; }
        table.rcp-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table.rcp-table th {
            background: #FEEDF7;
            color: #160E4B;
            text-align: left;
            font-size: 12.5px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 12px 14px;
        }
        table.rcp-table td {
            padding: 13px 14px;
            border-bottom: 1px solid #F3EDF2;
            font-size: 14px;
        }
        .rcp-totals {
            margin-left: auto;
            max-width: 280px;
            font-size: 14px;
        }
        .rcp-totals div {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
        }
        .rcp-totals .is-grand {
            border-top: 2px solid #F6D8EC;
            margin-top: 6px;
            padding-top: 10px;
            font-size: 16px;
            font-weight: 700;
            color: {{ $accent }};
        }
        .rcp-foot {
            margin-top: auto;
            break-inside: avoid;
            background: #FEEDF7;
            border-top: 1px solid #F6D8EC;
            padding: 18px 32px;
            text-align: center;
            font-size: 12px;
            color: #6B7280;
        }
        @page {
            size: A4 portrait;
            margin: 12mm 12mm 18mm 12mm;
            @bottom-left {
                content: "© {{ now()->year }} {{ addslashes($siteName) }} · Powered by {{ addslashes(brand()->productName()) }} · Developed by {{ addslashes(brand()->developerName()) }}";
                font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, sans-serif;
                font-size: 8pt;
                color: #6B7280;
                border-top: 1px solid #F6D8EC;
                padding-top: 6px;
                vertical-align: top;
            }
            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, sans-serif;
                font-size: 8.5pt;
                font-weight: 600;
                color: #160E4B;
                border-top: 1px solid #F6D8EC;
                padding-top: 6px;
                vertical-align: top;
            }
        }
        @media print {
            body { display: block; min-height: 0; background: #FFFFFF; padding: 0; }
            .rcp-toolbar { display: none !important; }
            .rcp-card { min-height: 0; overflow: visible; box-shadow: none; max-width: 100%; border-radius: 12px; }
            .rcp-table thead { display: table-header-group; }
            .rcp-grid, .rcp-box, .rcp-totals, .rcp-table tr { break-inside: avoid; }
        }
        @media screen and (max-width: 600px) {
            body { padding: 16px 8px; }
            .rcp-btn { padding: 10px; font-size: 12px; }
            table.rcp-table th, table.rcp-table td { padding: 9px 4px; font-size: 12px; }
            .rcp-table th, .rcp-table td:not(:first-child) { overflow-wrap: normal; }
            .rcp-table td:not(:first-child) { white-space: nowrap; }
            .rcp-grid { grid-template-columns: 1fr; }
            .rcp-head, .rcp-body { padding: 20px 14px; }
        }
    </style>
</head>
<body>
    <div class="rcp-toolbar">
        <a href="{{ $backUrl ?? (auth()->user()?->hasRole('user') ? route('my.orders') : route('orders.show', $order->order_uuid)) }}" class="rcp-btn rcp-btn-back">
            <i class="fa-solid fa-arrow-left"></i> {{ isset($backUrl) ? 'Back to Invoices & Receipts' : 'Back to Orders' }}
        </a>
        <button type="button" class="rcp-btn rcp-btn-print" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Print / Save PDF
        </button>
    </div>

    <div class="rcp-card">
        <div class="rcp-head">
            <div class="rcp-brand">
                <img src="{{ $logoSrc }}" alt="{{ $siteName }}">
                <div>
                    <div style="font-size: 18px; font-weight: 700;">{{ $siteName }}</div>
                    <div style="font-size: 11px; opacity: 0.85;">Order {{ $order->orderNumber() }} &bull; {{ $documentNumber }}</div>
                </div>
            </div>
            <span class="rcp-badge">{{ $isReceipt ? 'PAID RECEIPT' : 'INVOICE (' . strtoupper($order->payment_status) . ')' }}</span>
        </div>

        <div class="rcp-body">
            <div class="rcp-grid">
                <div class="rcp-box">
                    <h4>{{ $order->isGift() ? 'Recipient Delivery Info' : 'Billed & Shipped To' }}</h4>
                    <strong>{{ $order->customerName() }}</strong><br>
                    @if ($order->customerInfo)
                        {{ $order->customerInfo->address }}<br>
                        {{ collect([$order->customerInfo->city, $order->customerInfo->state, $order->customerInfo->zip])->filter()->implode(', ') }}<br>
                        {{ $order->customerInfo->countryName() }}<br>
                        @if ($order->customerInfo->phone)Phone: {{ $order->customerInfo->phone }}<br>@endif
                    @endif
                    @if ($order->customerEmail())Email: {{ $order->customerEmail() }}@endif
                </div>
                <div class="rcp-box">
                    <h4>Payment &amp; Order Info</h4>
                    <div><strong>Invoice #:</strong> {{ $order->invoiceNumber() }}</div>
                    @if ($isReceipt)<div><strong>Receipt #:</strong> {{ $order->receiptNumber() }}</div>@endif
                    <div><strong>Order Type:</strong> {{ $order->orderTypeLabel() }}</div>
                    <div><strong>Order Date:</strong> {{ $order->created_at->format('j M Y, g:i A') }}</div>
                    <div><strong>Order Status:</strong> {{ $order->statusLabel() }}</div>
                    <div><strong>Payment Method:</strong> {{ $order->isDirectPayment() ? 'Direct Bank Transfer' : $order->paymentLabel() }}</div>
                    <div><strong>Payment Status:</strong> <span style="color: {{ $order->isPaid() ? '#15803D' : '#D97706' }}; font-weight: 700;">{{ $order->isPaid() ? 'Confirmed Paid' : 'Pending' }}</span></div>
                    @if ($order->payment_completed_at)
                        <div><strong>Paid On:</strong> {{ $order->payment_completed_at->format('j M Y, g:i A') }}</div>
                    @endif
                    @if ($order->direct_payment_reference || $order->payhere_payment_id || $order->payment_id)
                        <div><strong>Reference:</strong> {{ $order->direct_payment_reference ?: ($order->payhere_payment_id ?: $order->payment_id) }}</div>
                    @endif
                </div>
            </div>

            @if ($order->isGift())
                <div class="rcp-box" style="margin-bottom: 20px; background: #FFF7FB; border-color: #F6D8EC;">
                    <h4 style="color: {{ $accent }};">Gift &amp; Sender Details @if ($order->gift_anonymous) &bull; Anonymous Sender @endif</h4>
                    <div><strong>Sender:</strong> {{ $order->giftSenderName() ?: 'N/A' }}@if ($order->gift_sender_phone) &middot; {{ $order->gift_sender_phone }}@endif @if ($order->gift_sender_email) &middot; {{ $order->gift_sender_email }}@endif</div>
                    @if ($order->gift_message)
                        <div style="margin-top: 4px;"><strong>Gift Note:</strong> "{{ $order->gift_message }}"</div>
                    @endif
                </div>
            @endif

            @if ($order->isStorePickup() && $order->pickup_store_name)
                <div class="rcp-box" style="margin-bottom: 20px; background: #FFF7FB; border-color: #F6D8EC;">
                    <h4 style="color: {{ $accent }};">Store Pickup Location</h4>
                    <div><strong>{{ $order->pickup_store_name }}</strong></div>
                    @if ($order->pickup_store_address)<div>{{ $order->pickup_store_address }}</div>@endif
                </div>
            @endif

            @if ($order->hasTracking())
                <div class="rcp-box" style="margin-bottom: 22px; background: #FFF5FB; border-color: #F6D8EC;">
                    <h4 style="color: {{ $accent }};">Courier &amp; Tracking</h4>
                    @if ($order->courier_name)<div><strong>Courier:</strong> {{ $order->courier_name }}</div>@endif
                    @if ($order->tracking_number)<div><strong>Tracking Number:</strong> {{ $order->tracking_number }}</div>@endif
                    @if ($order->courier_notes)<div>{{ $order->courier_notes }}</div>@endif
                    @if ($order->courier_tracking_url)
                        <div><a href="{{ $order->courier_tracking_url }}" target="_blank" rel="noopener" style="color: {{ $accent }}; font-weight: 600;">{{ $order->courier_tracking_url }}</a></div>
                    @endif
                </div>
            @endif

            <table class="rcp-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th style="text-align: center;">Qty</th>
                        <th style="text-align: right;">Unit Price</th>
                        <th style="text-align: right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->orderItems as $item)
                        @php
                            $opts = collect(json_decode($item->variation ?: '[]', true) ?: [])->pluck('name')->filter()->implode(' · ');
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $item->product?->name ?? 'Product' }}</strong>
                                @if ($opts)<div style="font-size: 12px; color: #757F95;">{{ $opts }}</div>@endif
                            </td>
                            <td style="text-align: center;">{{ $item->quantity }}</td>
                            <td style="text-align: right;">{{ $order->money($item->price) }}</td>
                            <td style="text-align: right; font-weight: 600;">{{ $order->money($item->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="rcp-totals">
                <div><span>Subtotal</span><strong>{{ $order->money($order->sub_total_amount) }}</strong></div>
                <div><span>Delivery {{ $order->delivery_option_name ? "({$order->delivery_option_name})" : '' }}</span><strong>{{ (float) $order->delivery_fee > 0 ? $order->money($order->delivery_fee) : 'Free' }}</strong></div>
                <div class="is-grand"><span>Total</span><span>{{ $order->money($order->total_amount) }}</span></div>
            </div>
        </div>

        <footer class="rcp-foot">
            Thank you for shopping with <strong>{{ $siteName }}</strong> &bull; &copy; {{ now()->year }} {{ $siteName }}. All rights reserved.<div style="margin-top:6px;">@include('layouts.partials.credit')</div>
        </footer>
    </div>
</body>
</html>

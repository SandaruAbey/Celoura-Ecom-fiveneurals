@push('title')
    Order {{ $order->orderNumber() }}
@endpush

@php
    // Each order shows in the currency it was paid in.
    $money = fn ($value) => $order->money($value);
    $status = $order->statusKey();
    $isPickup = $order->isStorePickup();
    $statusLabel = $status === 'pending' ? ($isPickup ? 'To prepare' : 'To ship') : $order->statusLabel();
    $badge = ['pending' => 'bg-warning', 'shipped' => 'bg-info', 'delivered' => 'bg-success', 'cancelled' => 'bg-secondary'][$status];
    $canUpdate = auth()->user()->can('update_order_management');
    $canDelete = auth()->user()->can('delete_order_management') && ! $order->isPlaced();
    $placed = $order->isPlaced();
    // The next step for an order on its way, as one clear button.
    $next = $placed
        ? ($isPickup
            ? ['pending' => ['shipped', 'Mark as ready for pickup', 'bx-store'], 'shipped' => ['delivered', 'Mark as picked up', 'bx-check-circle']][$status] ?? null
            : ['pending' => ['shipped', 'Mark as shipped', 'bx-package'], 'shipped' => ['delivered', 'Mark as delivered', 'bx-check-circle']][$status] ?? null)
        : null;
    $info = $order->customerInfo;
    $email = $order->customerEmail();
    $orderStatusLabels = $order->statusLabels();
    $history = collect([['label' => 'Order placed', 'by' => null, 'at' => $order->created_at]])
        ->when($order->payment_completed_at, fn ($items) => $items->push(['label' => 'Payment received', 'by' => null, 'at' => $order->payment_completed_at]))
        ->merge($order->logs->map(fn ($log) => [
            'label' => 'Marked as '.($orderStatusLabels[collect(\App\Models\Order::STATUS_VALUES)->search(fn ($values) => in_array(strtolower((string) $log->status), $values, true)) ?: 'pending'] ?? $log->status),
            'by' => $log->user?->name,
            'at' => $log->created_at,
        ]))
        ->sortByDesc('at')
        ->values();
@endphp

<x-app-layout>

    <div class="adm-page adm-order-page">
        {{-- Print-only Professional Order Details Document (Matches Branded Invoice Style) --}}
        @php
            $invHeaderBg = brand()->emailHeaderBg();
            $invHeaderText = brand()->emailHeaderText();
            $invAccent = brand()->emailAccentColor();
            $printLogoSrc = brand()->storefrontLogoUrl() ?: brand()->logoUrl();
        @endphp
        <style>
            .adm-screen-only {
                display: grid;
                gap: 20px;
            }
            .adm-order-meta-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 20px;
            }
            .adm-order-meta-col + .adm-order-meta-col {
                border-left: 1px solid #EBEBED;
                padding-left: 20px;
            }
            .adm-gift-inline-grid {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 10px 16px;
            }
            @media (max-width: 767.98px) {
                .adm-order-meta-grid,
                .adm-gift-inline-grid {
                    grid-template-columns: 1fr;
                    gap: 14px;
                }
                .adm-order-meta-col + .adm-order-meta-col {
                    border-left: 0;
                    border-top: 1px solid #EBEBED;
                    padding-left: 0;
                    padding-top: 14px;
                }
            }
            .adm-print-sheet {
                display: none;
            }
            @page {
                size: A4 portrait;
                margin: 12mm 12mm 18mm 12mm;
                @bottom-left {
                    content: "© {{ now()->year }} {{ addslashes(brand()->siteName()) }} · Powered by {{ addslashes(brand()->productName()) }} · Developed by {{ addslashes(brand()->developerName()) }}";
                    font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                    font-size: 8pt;
                    color: #71717A;
                    border-top: 1px solid #D4D4D8;
                    padding-top: 6px;
                    vertical-align: top;
                }
                @bottom-right {
                    content: "Page " counter(page) " of " counter(pages);
                    font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                    font-size: 8.5pt;
                    font-weight: 600;
                    color: #17171A;
                    border-top: 1px solid #D4D4D8;
                    padding-top: 6px;
                    vertical-align: top;
                }
            }
            @media print {
                .adm-screen-only,
                .adm-print-header,
                .adm-print-footer {
                    display: none !important;
                }
                .adm-print-sheet {
                    display: block !important;
                    width: 100% !important;
                    color: #160E4B;
                    font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
                .adm-ps-head {
                    background: {{ $invHeaderBg }} !important;
                    color: {{ $invHeaderText }} !important;
                    border: 1px solid #F6D8EC;
                    border-bottom: 2px solid {{ $invAccent }} !important;
                    border-radius: 14px;
                    padding: 20px 24px;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    gap: 16px;
                    margin-bottom: 18px;
                }
                .adm-ps-brand {
                    display: flex;
                    align-items: center;
                    gap: 12px;
                }
                .adm-ps-brand img {
                    height: 46px;
                    width: auto;
                    object-fit: contain;
                }
                .adm-ps-site {
                    font-size: 18px;
                    font-weight: 700;
                    color: {{ $invHeaderText }} !important;
                    line-height: 1.2;
                }
                .adm-ps-sub {
                    font-size: 11px;
                    color: {{ $invHeaderText }} !important;
                    opacity: 0.85;
                    margin-top: 2px;
                }
                .adm-ps-badge {
                    background: {{ $invAccent }} !important;
                    color: #FFFFFF !important;
                    padding: 5px 14px;
                    border-radius: 999px;
                    font-size: 11px;
                    font-weight: 700;
                    letter-spacing: 0.06em;
                    text-transform: uppercase;
                    display: inline-block;
                }
                .adm-ps-grid {
                    display: grid;
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 14px;
                    margin-bottom: 16px;
                    break-inside: avoid;
                }
                .adm-ps-box {
                    background: #FAFAFC !important;
                    border: 1px solid #E4E4E7;
                    border-radius: 10px;
                    padding: 13px 15px;
                    font-size: 12.5px;
                    line-height: 1.55;
                    break-inside: avoid;
                }
                .adm-ps-box h4 {
                    margin: 0 0 7px;
                    font-size: 10.5px;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.06em;
                    color: #71717A;
                }
                .adm-ps-box-gift {
                    background: #FFF7FB !important;
                    border-color: #F6D8EC !important;
                    margin-bottom: 16px;
                }
                .adm-ps-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 16px;
                }
                .adm-ps-table thead {
                    display: table-header-group;
                }
                .adm-ps-table th {
                    background: #FEEDF7 !important;
                    color: #160E4B !important;
                    text-align: left;
                    font-size: 11px;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.04em;
                    padding: 10px 12px;
                }
                .adm-ps-table td {
                    padding: 10px 12px;
                    border-bottom: 1px solid #ECECF0;
                    font-size: 12.5px;
                    vertical-align: top;
                }
                .adm-ps-table tr {
                    break-inside: avoid;
                }
                .adm-ps-totals {
                    margin-left: auto;
                    max-width: 280px;
                    font-size: 13px;
                    break-inside: avoid;
                    margin-bottom: 18px;
                }
                .adm-ps-totals > div {
                    display: flex;
                    justify-content: space-between;
                    padding: 5px 0;
                }
                .adm-ps-totals .is-grand {
                    border-top: 2px solid #F6D8EC;
                    margin-top: 6px;
                    padding-top: 9px;
                    font-size: 15px;
                    font-weight: 700;
                    color: {{ $invAccent }} !important;
                }
                .adm-ps-history {
                    margin: 0;
                    padding: 0;
                    list-style: none;
                    font-size: 12px;
                }
                .adm-ps-history li {
                    display: flex;
                    justify-content: space-between;
                    gap: 12px;
                    padding: 4px 0;
                    border-bottom: 1px dashed #E4E4E7;
                }
                .adm-ps-history li:last-child {
                    border-bottom: 0;
                }
            }
        </style>

        {{-- Dedicated Print-Only Professional Order Details Sheet --}}
        <div class="adm-print-sheet" aria-hidden="true">
            <div class="adm-ps-head">
                <div class="adm-ps-brand">
                    @if ($printLogoSrc)
                        <img src="{{ $printLogoSrc }}" alt="{{ brand()->siteName() }}">
                    @endif
                    <div>
                        <div class="adm-ps-site">{{ brand()->siteName() }}</div>
                        <div class="adm-ps-sub">
                            @if ($config && ($config->support_email || $config->support_phone))
                                {{ collect([$config->support_email, $config->support_phone])->filter()->implode(' · ') }}
                            @else
                                Order {{ $order->orderNumber() }} &bull; {{ $order->invoiceNumber() }}
                            @endif
                        </div>
                    </div>
                </div>
                <div style="text-align: right;">
                    <span class="adm-ps-badge">ORDER DETAILS</span>
                    <div class="adm-ps-sub" style="margin-top: 5px;">{{ $order->orderNumber() }} &bull; {{ $order->created_at->format('j M Y') }}</div>
                </div>
            </div>

            <div class="adm-ps-grid">
                <div class="adm-ps-box">
                    <h4>{{ $order->isGift() ? 'Recipient Delivery Info' : ($isPickup ? 'Pickup Contact' : 'Customer & Shipping Address') }}</h4>
                    <strong>{{ $order->customerName() }}</strong><br>
                    @if ($info)
                        {{ $info->address }}<br>
                        {{ collect([$info->city, $info->state, $info->zip])->filter()->implode(', ') }}<br>
                        {{ $info->countryName() }}<br>
                        @if ($info->phone)Phone: {{ $info->phone }}<br>@endif
                    @endif
                    @if ($email)Email: {{ $email }}@endif
                </div>
                <div class="adm-ps-box">
                    <h4>Order &amp; Payment Summary</h4>
                    <div><strong>Order #:</strong> {{ $order->orderNumber() }}</div>
                    <div><strong>Invoice #:</strong> {{ $order->invoiceNumber() }}</div>
                    <div><strong>Order Type:</strong> {{ $order->orderTypeLabel() }}</div>
                    <div><strong>Placed On:</strong> {{ $order->created_at->format('j M Y, g:i A') }}</div>
                    <div><strong>Order Status:</strong> {{ $order->statusLabel() }}</div>
                    <div><strong>Payment Method:</strong> {{ $order->isDirectPayment() ? 'Direct Bank Transfer' : ($order->paymentLabel() ?: 'Not recorded') }}</div>
                    <div><strong>Payment Status:</strong>
                        <span style="font-weight: 700; color: {{ $order->isPaid() ? '#15803D' : '#D97706' }};">
                            {{ $order->isPaid() ? 'Paid' : ($order->isCashOnDelivery() ? 'Collect on delivery' : 'Pending') }}
                        </span>
                    </div>
                    @if ($order->payment_completed_at)
                        <div><strong>Paid On:</strong> {{ $order->payment_completed_at->format('j M Y, g:i A') }}</div>
                    @endif
                    @if ($order->direct_payment_reference || $order->payhere_payment_id || $order->payment_id)
                        <div><strong>Reference:</strong> {{ $order->direct_payment_reference ?: ($order->payhere_payment_id ?: $order->payment_id) }}</div>
                    @endif
                </div>
            </div>

            @if ($order->isGift())
                <div class="adm-ps-box adm-ps-box-gift">
                    <h4 style="color: {{ $invAccent }};">Gift &amp; Sender Details @if ($order->gift_anonymous) &bull; Anonymous Sender @endif</h4>
                    <div>
                        <strong>Sender:</strong> {{ $order->giftSenderName() ?: 'N/A' }}
                        @if ($order->gift_sender_phone) &middot; {{ $order->gift_sender_phone }}@endif
                        @if ($order->gift_sender_email) &middot; {{ $order->gift_sender_email }}@endif
                    </div>
                    @if ($order->gift_message)
                        <div style="margin-top: 4px;"><strong>Gift Message:</strong> "{{ $order->gift_message }}"</div>
                    @endif
                    @if ($order->gift_anonymous)
                        <div style="margin-top: 4px; color: #9A3412; font-weight: 600;">Note: Sender requested anonymity — do not reveal sender details to recipient.</div>
                    @endif
                </div>
            @endif

            @if ($isPickup && $order->pickup_store_name)
                <div class="adm-ps-box" style="margin-bottom: 16px;">
                    <h4>Pickup Store Location</h4>
                    <strong>{{ $order->pickup_store_name }}</strong>
                    @if ($order->pickup_store_address) — {{ $order->pickup_store_address }}@endif
                </div>
            @elseif ($order->hasTracking())
                <div class="adm-ps-box" style="margin-bottom: 16px;">
                    <h4>Courier &amp; Tracking</h4>
                    @if ($order->courier_name)<div><strong>Courier:</strong> {{ $order->courier_name }}</div>@endif
                    @if ($order->tracking_number)<div><strong>Tracking #:</strong> {{ $order->tracking_number }}</div>@endif
                    @if ($order->courier_notes)<div><strong>Notes:</strong> {{ $order->courier_notes }}</div>@endif
                </div>
            @endif

            <table class="adm-ps-table">
                <thead>
                    <tr>
                        <th style="width: 36px;">#</th>
                        <th>Item</th>
                        <th style="text-align: right;">Unit Price</th>
                        <th style="text-align: center; width: 64px;">Qty</th>
                        <th style="text-align: right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->orderItems as $item)
                        @php
                            $options = collect(json_decode($item->variation ?: '[]', true) ?: [])->pluck('name')->filter()->implode(' · ');
                        @endphp
                        <tr>
                            <td style="color: {{ $invAccent }}; font-weight: 700;">{{ $loop->iteration }}</td>
                            <td>
                                <div style="font-weight: 600; color: #160E4B;">{{ $item->product?->name ?? 'Product no longer in store' }}</div>
                                @if ($options !== '')
                                    <div style="font-size: 11px; color: #71717A; margin-top: 2px;">{{ $options }}</div>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap;">{{ $money($item->price) }}</td>
                            <td style="text-align: center;">{{ $item->quantity }}</td>
                            <td style="text-align: right; font-weight: 600; white-space: nowrap;">{{ $money($item->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="adm-ps-totals">
                <div><span>Subtotal</span><span>{{ $money($order->sub_total_amount) }}</span></div>
                <div>
                    <span>Delivery @if ($order->delivery_option_name)({{ $order->delivery_option_name }})@endif</span>
                    <span>{{ (float) $order->delivery_fee > 0 ? $money($order->delivery_fee) : 'Free' }}</span>
                </div>
                <div class="is-grand"><span>Total</span><span>{{ $money($order->total_amount) }}</span></div>
                @unless ($order->currencyModel()->is_base)
                    <div style="font-size: 11.5px; color: #71717A;">
                        <span>In {{ \App\Models\Currency::base()->code }}</span>
                        <span>{{ \App\Models\Currency::base()->format($order->inBase($order->total_amount)) }}</span>
                    </div>
                @endunless
            </div>

            @if ($order->payment_remarks)
                <div class="adm-ps-box" style="margin-bottom: 14px;">
                    <h4>Payment Remarks</h4>
                    <div>{{ $order->payment_remarks }}</div>
                </div>
            @endif

            @if ($history->isNotEmpty())
                <div class="adm-ps-box">
                    <h4>Order History</h4>
                    <ul class="adm-ps-history">
                        @foreach ($history as $event)
                            <li>
                                <span><strong>{{ $event['label'] }}</strong>@if ($event['by']) · by {{ $event['by'] }}@endif</span>
                                <span style="color: #71717A; white-space: nowrap;">{{ $event['at']?->format('j M Y, g:i A') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="adm-screen-only">
        <header class="adm-page-head">
            <div>
                <a class="adm-back adm-no-print" href="{{ route('orders') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Orders</a>
                <div class="adm-order-title">
                    <h1 class="adm-page-title">Order {{ $order->orderNumber() }}</h1>
                    <div class="text-muted">Invoice {{ $order->invoiceNumber() }}</div>
                    <span class="badge {{ $badge }}">{{ $statusLabel }}</span>
                    <span class="badge {{ $order->isPaid() ? 'bg-success' : 'bg-warning' }}">{{ $order->isPaid() ? 'Paid' : 'Not paid' }}</span>
                    @if ($order->isGift())
                        <span class="badge" style="background: #F82BA9; color: #FFFFFF;"><i class="bx bx-gift me-1" aria-hidden="true"></i>Gift Order</span>
                    @elseif ($order->isStorePickup())
                        <span class="badge bg-info"><i class="bx bx-store me-1" aria-hidden="true"></i>Store Pickup</span>
                    @endif
                </div>
                <p class="adm-page-sub">Placed {{ $order->created_at->format('j M Y \a\t g:i A') }}@unless ($placed) · card payment not finished @endunless</p>
            </div>
            <div class="adm-page-actions adm-no-print">
                <a class="btn btn-secondary" href="{{ route('my.orders.receipt', $order->isPaid() ? $order->receipt_uuid : $order->invoice_uuid) }}" target="_blank" rel="noopener">
                    <i class="bx bx-receipt me-1" aria-hidden="true"></i>Invoice / Receipt
                </a>
                <div class="btn-group">
                    <button class="btn btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bx bx-sticker me-1" aria-hidden="true"></i>Download Sticker
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="{{ route('orders.sticker', [$order->order_uuid, 'shape' => 'circle']) }}" target="_blank" rel="noopener">
                                <i class="bx bx-circle me-2" aria-hidden="true"></i>Circle Sticker
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('orders.sticker', [$order->order_uuid, 'shape' => 'square']) }}" target="_blank" rel="noopener">
                                <i class="bx bx-square-rounded me-2" aria-hidden="true"></i>Square Sticker
                            </a>
                        </li>
                    </ul>
                </div>
                <button class="btn btn-secondary" type="button" onclick="window.print()">
                    <i class="bx bx-printer me-1" aria-hidden="true"></i>Print
                </button>
                @if ($canDelete)
                    <button class="btn btn-secondary" type="button" data-bs-toggle="modal" data-bs-target="#deleteOrder">
                        <i class="bx bx-trash me-1" aria-hidden="true"></i>Delete
                    </button>
                @endif
                @if ($canUpdate && $placed && ! $order->isCancelled())
                    <button class="btn btn-secondary" type="button" data-bs-toggle="modal" data-bs-target="#cancelOrder">Cancel order</button>
                @endif
                @if ($canUpdate && $next)
                    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#nextStep">
                        <i class="bx {{ $next[2] }} me-1" aria-hidden="true"></i>{{ $next[1] }}
                    </button>
                @endif
            </div>
        </header>

        <div class="adm-form-grid">
            <div class="adm-form-main">
                <section class="card adm-panel" aria-labelledby="orderCustomerTitle">
                    <div class="adm-order-meta-grid">
                        <div class="adm-order-meta-col">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <h2 class="adm-panel-title mb-0" id="orderCustomerTitle" style="font-size: 14px;">Customer</h2>
                                @if ($order->user?->hasRole('user'))
                                    @can('view_customer_management')
                                        <a class="small fw-medium adm-no-print" href="{{ route('customers.show', $order->user_id) }}" style="color: #52525B; font-size: 12px;">View profile →</a>
                                    @endcan
                                @endif
                            </div>
                            <div class="fw-semibold text-dark" style="font-size: 14px;">{{ $order->customerName() }}</div>
                            @if ($customerOrders > 0)
                                <div class="text-muted mb-2" style="font-size: 12px;">{{ $customerOrders }} {{ Str::plural('order', $customerOrders) }} placed</div>
                            @endif
                            <ul class="adm-order-contact mb-0" style="font-size: 13px;">
                                @if ($email)
                                    <li><i class="bx bx-envelope" aria-hidden="true"></i><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                                @endif
                                @if ($info?->phone)
                                    <li><i class="bx bx-phone" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $info->phone) }}">{{ $info->phone }}</a></li>
                                @endif
                            </ul>
                        </div>

                        <div class="adm-order-meta-col">
                            <h2 class="adm-panel-title mb-2" id="orderAddressTitle" style="font-size: 14px;">{{ $order->isGift() ? 'Recipient delivery address' : ($order->isStorePickup() ? 'Pickup contact' : 'Shipping address') }}</h2>
                            @if ($info)
                                <address class="adm-order-address mb-0" style="font-size: 13px; line-height: 1.55;">
                                    <span class="fw-semibold text-dark">{{ $order->customerName() }}</span><br>
                                    {{ $info->address }}<br>
                                    {{ collect([$info->city, $info->state, $info->zip])->filter()->implode(' ') }}<br>
                                    {{ $info->countryName() }}
                                </address>
                            @else
                                <p class="adm-panel-note mb-0">No address was saved with this order.</p>
                            @endif
                        </div>
                    </div>

                    @if ($order->isGift())
                        <div class="mt-3 pt-3" style="border-top: 1px solid #EBEBED;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <h2 class="adm-panel-title mb-0 d-flex align-items-center gap-1" id="orderGiftTitle" style="font-size: 13.5px;">
                                    <i class="bx bx-gift" style="color: #FF7424; font-size: 16px;" aria-hidden="true"></i>
                                    <span>Gift &amp; Sender Details</span>
                                </h2>
                                @if ($order->gift_anonymous)
                                    <span class="badge bg-warning" style="font-size: 11px;">Anonymous Sender</span>
                                @endif
                            </div>

                            @if ($order->gift_anonymous)
                                <div class="p-2 px-3 small mb-2" style="background: #FAFAFA; border: 1px solid #E4E4E7; border-left: 3px solid #FF7424; border-radius: 8px; color: #17171A; font-size: 12.5px;">
                                    <i class="bx bx-hide me-1" style="color: #FF7424;" aria-hidden="true"></i>Sender requested to remain <strong>anonymous</strong> — do not reveal sender details to the recipient.
                                </div>
                            @endif

                            <div class="adm-gift-inline-grid" style="font-size: 13px;">
                                @if ($order->giftSenderName() !== '')
                                    <div>
                                        <div class="text-muted" style="font-size: 11.5px;">Sender Name</div>
                                        <div class="fw-medium text-dark">{{ $order->giftSenderName() }}</div>
                                    </div>
                                @endif
                                @if ($order->gift_sender_phone)
                                    <div>
                                        <div class="text-muted" style="font-size: 11.5px;">Sender Phone</div>
                                        <div><a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->gift_sender_phone) }}" class="text-dark">{{ $order->gift_sender_phone }}</a></div>
                                    </div>
                                @endif
                                @if ($order->gift_sender_email)
                                    <div>
                                        <div class="text-muted" style="font-size: 11.5px;">Sender Email</div>
                                        <div class="text-break"><a href="mailto:{{ $order->gift_sender_email }}" class="text-dark">{{ $order->gift_sender_email }}</a></div>
                                    </div>
                                @endif
                            </div>

                            @if ($order->gift_message)
                                <div class="mt-2 p-2 px-3 small fst-italic" style="background: #FAFAFA; border: 1px solid #EBEBED; border-radius: 8px; color: #17171A; font-size: 12.5px;">
                                    <span class="fst-normal text-muted me-1">Gift Note:</span>"{{ $order->gift_message }}"
                                </div>
                            @endif
                        </div>
                    @endif
                </section>

                <section class="card adm-panel adm-order-items-card" aria-labelledby="orderItemsTitle">
                    <h2 class="adm-panel-title mb-3" id="orderItemsTitle">
                        {{ $order->orderItems->sum('quantity') }} {{ Str::plural('item', $order->orderItems->sum('quantity')) }}
                    </h2>
                    <ul class="adm-order-items">
                        @foreach ($order->orderItems as $item)
                            @php
                                $options = collect(json_decode($item->variation ?: '[]', true) ?: [])->pluck('name')->filter()->implode(' · ');
                            @endphp
                            <li class="adm-order-item">
                                <span class="adm-order-item-num" aria-label="Item {{ $loop->iteration }}">{{ $loop->iteration }}</span>
                                <div class="adm-order-item-info">
                                    @if ($item->product)
                                        @can('update_product_management')
                                            <a class="adm-product-name" href="{{ route('products.edit', $item->product->id) }}">{{ $item->product->name }}</a>
                                        @else
                                            <span class="adm-product-name">{{ $item->product->name }}</span>
                                        @endcan
                                    @else
                                        <span class="adm-product-name">Product no longer in the store</span>
                                    @endif
                                    @if ($options !== '')
                                        <span class="adm-product-meta">{{ $options }}</span>
                                    @endif
                                </div>
                                <span class="adm-order-item-qty">{{ $money($item->price) }} × {{ $item->quantity }}</span>
                                <span class="adm-num adm-order-item-total">{{ $money($item->total) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="adm-order-sum">
                        <div><dt>Subtotal</dt><dd>{{ $money($order->sub_total_amount) }}</dd></div>
                        <div>
                            <dt>Delivery @if ($order->delivery_option_name)<span class="adm-product-meta">({{ $order->delivery_option_name }})</span>@endif</dt>
                            <dd>{{ (float) $order->delivery_fee > 0 ? $money($order->delivery_fee) : 'Free' }}</dd>
                        </div>
                        <div class="is-total"><dt>Total</dt><dd>{{ $money($order->total_amount) }}</dd></div>
                        @unless ($order->currencyModel()->is_base)
                            <div><dt>In {{ \App\Models\Currency::base()->code }}</dt><dd title="At the rate when ordered: {{ $order->currencyModel()->code }} 1 = {{ number_format((float) $order->exchange_rate, 2) }}">{{ \App\Models\Currency::base()->format($order->inBase($order->total_amount)) }}</dd></div>
                        @endunless
                    </dl>
                </section>

                <section class="card adm-panel" aria-labelledby="orderPaymentTitle">
                    <div class="adm-panel-head mb-3">
                        <h2 class="adm-panel-title" id="orderPaymentTitle">Payment Details</h2>
                        <span class="badge {{ $order->isPaid() ? 'bg-success' : 'bg-warning' }}">
                            {{ $order->isPaid() ? 'Paid' : ($order->isDirectPayment() ? 'Awaiting verification' : ($order->isCashOnDelivery() ? 'Collect on delivery' : 'Not paid')) }}
                        </span>
                    </div>
                    <dl class="adm-order-facts">
                        <div><dt>Method</dt><dd>{{ $order->isDirectPayment() ? 'Direct Bank Transfer' : ($order->paymentLabel() ?: 'Not recorded') }}</dd></div>
                        <div>
                            <dt>Status</dt>
                            <dd>
                                @if ($order->isPaid())
                                    Paid{{ $order->payment_completed_at ? ' on '.$order->payment_completed_at->format('j M Y') : '' }}@if ($order->paymentConfirmedBy) · confirmed by {{ $order->paymentConfirmedBy->name }}@endif
                                @elseif ($order->isDirectPayment())
                                    <span class="badge bg-warning">Awaiting confirmation</span>
                                @elseif ($order->payment_option === 'cash_on_delivery')
                                    To be collected on delivery
                                @else
                                    Not paid
                                @endif
                            </dd>
                        </div>

                        @if ($order->isDirectPayment())
                            @if ($order->direct_payment_bank)
                                <div><dt>Bank name</dt><dd>{{ $order->direct_payment_bank }}</dd></div>
                            @endif
                            @if ($order->direct_payment_date)
                                <div><dt>Transfer date</dt><dd>{{ $order->direct_payment_date->format('j M Y') }}</dd></div>
                            @endif
                            @if ($order->direct_payment_amount !== null)
                                <div><dt>Amount transferred</dt><dd class="adm-num">{{ $money($order->direct_payment_amount) }}</dd></div>
                            @endif
                            @if ($order->direct_payment_reference)
                                <div><dt>Reference number</dt><dd class="fw-medium">{{ $order->direct_payment_reference }}</dd></div>
                            @endif
                            @if ($order->payment_remarks)
                                <div><dt>Admin remarks</dt><dd class="text-wrap">{{ $order->payment_remarks }}</dd></div>
                            @endif
                        @endif

                        @if ($order->card_no)
                            <div><dt>Card</dt><dd>•••• {{ substr(preg_replace('/\D/', '', $order->card_no), -4) }}{{ $order->card_holder_name ? ' · '.$order->card_holder_name : '' }}</dd></div>
                        @endif
                        @if ($order->payhere_payment_id || $order->payment_id)
                            <div><dt>Reference</dt><dd class="text-break">{{ $order->payhere_payment_id ?: $order->payment_id }}</dd></div>
                        @endif
                    </dl>

                    @if ($order->isDirectPayment() && $order->direct_payment_slip)
                        @php
                            $slipUrl = route('orders.slip', $order->order_uuid);
                            $slipIsPdf = str_ends_with(strtolower($order->direct_payment_slip), '.pdf');
                        @endphp
                        <div class="adm-direct-slip-box mt-3 pt-3 border-top">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="fw-semibold" style="font-size: 13px; color: #17171A;">Payment Slip</span>
                                <a href="{{ $slipUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-secondary adm-no-print">
                                    <i class="bx bx-link-external me-1" aria-hidden="true"></i>Open full slip
                                </a>
                            </div>
                            @if ($slipIsPdf)
                                <a href="{{ $slipUrl }}" target="_blank" rel="noopener" class="adm-slip-pdf-link">
                                    <i class="bx bxs-file-pdf" aria-hidden="true"></i>
                                    <span>View uploaded PDF payment slip</span>
                                </a>
                            @else
                                <a href="{{ $slipUrl }}" target="_blank" rel="noopener" class="d-inline-block">
                                    <img src="{{ $slipUrl }}" alt="Direct payment slip for order {{ $order->orderNumber() }}" class="adm-slip-thumb" loading="lazy">
                                </a>
                            @endif
                        </div>
                    @endif

                    @if ($canUpdate && $placed && ! $order->isPaid() && $order->requiresPaymentBeforeFulfillment())
                        <div class="p-3 mt-3 mb-0 adm-no-print d-flex align-items-center justify-content-between gap-2" style="background: #FAFAFA; border: 1px solid #E4E4E7; border-left: 3px solid #FF7424; border-radius: 10px; font-size: 13px; color: #17171A;">
                            <span><i class="bx bx-shield-quarter me-1" style="color: #FF7424;" aria-hidden="true"></i>Verify payment in <strong>Order &amp; Payment Status</strong> before shipping.</span>
                            <a href="#orderStatusPanel" class="fw-semibold text-dark text-nowrap" onclick="document.getElementById('orderPaymentField')?.focus();">Go to status →</a>
                        </div>
                    @endif
                </section>

                <section class="card adm-panel" aria-labelledby="orderHistoryTitle">
                    <h2 class="adm-panel-title mb-3" id="orderHistoryTitle">History</h2>
                    @if ($order->isCancelled() && $order->cancellation_reason)
                        <p class="adm-order-reason"><strong>Reason for cancelling:</strong> {{ $order->cancellation_reason }}</p>
                    @endif
                    <ol class="adm-order-history">
                        @foreach ($history as $event)
                            <li>
                                <span class="adm-order-history-label">{{ $event['label'] }}</span>
                                <span class="adm-product-meta">
                                    {{ $event['at']?->format('j M Y, g:i A') }}@if ($event['by']) · by {{ $event['by'] }}@endif
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>

            <div class="adm-form-side">
                @if ($canUpdate && $placed)
                    @php
                        $isCod = $order->isCashOnDelivery();
                        $requiresPrepay = $order->requiresPaymentBeforeFulfillment();
                        $selectedPaymentStatus = old('payment_status', $order->isPaid() ? 'paid' : 'pending');
                        $selectedOrderStatus = old('order_status', $status);
                    @endphp
                    <section class="card adm-panel adm-no-print" id="orderStatusPanel" aria-labelledby="orderStatusTitle">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                            <h2 class="adm-panel-title mb-0" id="orderStatusTitle">Order &amp; Payment Status</h2>
                            <span class="badge {{ $order->isPaid() ? 'bg-success' : 'bg-warning' }}" style="font-size: 11px;">
                                {{ $order->isPaid() ? 'Paid' : 'Not paid' }}
                            </span>
                        </div>
                        <p class="adm-panel-note mt-0 mb-3">
                            Manage payment verification and order status together.
                            @if ($requiresPrepay)
                                Verify payment before marking as {{ $isPickup ? 'Ready for Pickup or Picked Up' : 'Shipped or Delivered' }}.
                            @else
                                Cash on Delivery: confirm payment status when marking as {{ $isPickup ? 'Picked Up' : 'Delivered' }}.
                            @endif
                        </p>

                        @error('payment_status')
                            <div class="alert alert-danger py-2 px-3 small mb-3" role="alert">
                                <i class="bx bx-error-circle me-1" aria-hidden="true"></i>{{ $message }}
                            </div>
                        @enderror

                        <form method="POST" action="{{ route('orders.status', $order->order_uuid) }}" id="unifiedStatusForm" class="js-courier-form"
                              data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}"
                              data-ad-save-label="Save changes"
                              data-is-cod="{{ $isCod ? '1' : '0' }}"
                              data-is-pickup="{{ $isPickup ? '1' : '0' }}">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1" for="orderPaymentField">
                                    Payment status
                                    <span class="text-muted fw-normal">({{ $order->isDirectPayment() ? 'Bank Transfer' : ($order->paymentLabel() ?: 'Payment') }})</span>
                                </label>
                                <select class="form-select @error('payment_status') is-invalid @enderror" id="orderPaymentField" name="payment_status">
                                    <option value="pending" @selected($selectedPaymentStatus === 'pending')>
                                        {{ $order->isDirectPayment() ? 'Not paid — Awaiting verification' : ($isCod ? 'Not paid — Collect on delivery' : 'Not paid') }}
                                    </option>
                                    <option value="paid" @selected($selectedPaymentStatus === 'paid')>
                                        {{ $order->isDirectPayment() ? 'Paid — Verified' : ($isCod ? 'Paid — Cash collected' : 'Paid') }}
                                    </option>
                                </select>
                            </div>

                            @if ($order->isDirectPayment())
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold mb-1" for="paymentRemarksField">Payment Verification Remarks</label>
                                    <textarea class="form-control form-control-sm @error('payment_remarks') is-invalid @enderror" id="paymentRemarksField" name="payment_remarks"
                                        rows="2" maxlength="1000" placeholder="Bank statement match, slip verification note...">{{ old('payment_remarks', $order->payment_remarks) }}</textarea>
                                    @error('payment_remarks')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endif

                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1" for="orderStatusField">Order status</label>
                                <select class="form-select @error('order_status') is-invalid @enderror" id="orderStatusField" name="order_status">
                                    @foreach ($orderStatusLabels as $key => $label)
                                        <option value="{{ $key }}" @selected($selectedOrderStatus === $key)>{{ $key === 'pending' ? ($isPickup ? 'To prepare (processing)' : 'To ship (processing)') : $label }}</option>
                                    @endforeach
                                </select>
                                @error('order_status')
                                    <div class="invalid-feedback d-block mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div id="prepayVerifyWarning" class="p-3 mb-3 d-none" role="alert" style="background: #FAFAFA; border: 1px solid #E4E4E7; border-left: 3px solid #FF7424; border-radius: 10px;">
                                <div class="fw-semibold small d-flex align-items-center gap-1 mb-1" style="color: #17171A;">
                                    <i class="bx bx-shield-quarter" style="color: #FF7424; font-size: 16px;" aria-hidden="true"></i>
                                    <span>Payment verification required</span>
                                </div>
                                <div class="small" style="color: #52525B;">Verify payment and switch <strong>Payment status</strong> to <strong>Paid</strong> before advancing this order.</div>
                                <button type="button" class="btn btn-sm btn-primary mt-2" id="quickMarkPaidBtn">
                                    <i class="bx bx-check-circle me-1" aria-hidden="true"></i>Mark Payment as Paid
                                </button>
                            </div>

                            <div id="codDeliveryNotice" class="p-3 mb-3 d-none" role="alert" style="background: #FAFAFA; border: 1px solid #E4E4E7; border-left: 3px solid #FF7424; border-radius: 10px;">
                                <div class="fw-semibold small d-flex align-items-center gap-1 mb-1" style="color: #17171A;">
                                    <i class="bx bx-money" style="color: #FF7424; font-size: 16px;" aria-hidden="true"></i>
                                    <span>COD Payment Check</span>
                                </div>
                                <div class="small" style="color: #52525B;">Cash on Delivery is still marked <strong>Not paid</strong>. Did you collect payment on {{ $isPickup ? 'pickup' : 'delivery' }}?</div>
                                <button type="button" class="btn btn-sm btn-primary mt-2" id="quickCodPaidBtn">
                                    <i class="bx bx-check-circle me-1" aria-hidden="true"></i>Yes, Mark as Paid
                                </button>
                            </div>

                            @unless ($isPickup)
                                <div class="mt-3 pt-3 mb-3" style="border-top: 1px solid #EBEBED;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-semibold text-dark" style="font-size: 13.5px;">Courier &amp; Tracking</span>
                                        @can('view_courier_management')
                                            <a href="{{ route('couriers.index') }}" class="small" style="font-size: 12px; color: #52525B;">Manage couriers</a>
                                        @endcan
                                    </div>
                                    <div class="text-muted mb-2" style="font-size: 12px;">Optional. Shown to the customer on their order profile &amp; emails.</div>

                                    <div class="mb-2">
                                        <label class="form-label small mb-1" for="unifiedCourierId">Select Configured Courier</label>
                                        <select id="unifiedCourierId" name="courier_id" class="form-select form-select-sm js-courier-select">
                                            <option value="">— Custom / None —</option>
                                            @foreach ($couriers as $c)
                                                <option value="{{ $c->id }}"
                                                    data-name="{{ $c->name }}"
                                                    data-url="{{ $c->tracking_url }}"
                                                    data-notes="{{ trim($c->notes . ($c->phone ? ' · Tel: ' . $c->phone : '')) }}"
                                                    @selected((int) old('courier_id', $order->courier_id) === (int) $c->id)>
                                                    {{ $c->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small mb-1" for="unifiedCourierName">Courier Name</label>
                                        <input type="text" id="unifiedCourierName" name="courier_name" class="form-control form-control-sm js-courier-name" value="{{ old('courier_name', $order->courier_name) }}" maxlength="120" placeholder="e.g., Domex Courier">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small mb-1" for="unifiedTrackingNo">Tracking Number</label>
                                        <input type="text" id="unifiedTrackingNo" name="tracking_number" class="form-control form-control-sm" value="{{ old('tracking_number', $order->tracking_number) }}" maxlength="120" placeholder="Waybill / Tracking #">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small mb-1" for="unifiedTrackingUrl">Courier Tracking Page URL</label>
                                        <input type="url" id="unifiedTrackingUrl" name="courier_tracking_url" class="form-control form-control-sm js-courier-url @error('courier_tracking_url') is-invalid @enderror" value="{{ old('courier_tracking_url', $order->courier_tracking_url) }}" maxlength="255" placeholder="https://...">
                                        @error('courier_tracking_url')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="form-label small mb-1" for="unifiedCourierNotes">Relevant Details / Notes</label>
                                        <textarea id="unifiedCourierNotes" name="courier_notes" class="form-control form-control-sm js-courier-notes" rows="2" maxlength="500" placeholder="Delivery notes or courier phone">{{ old('courier_notes', $order->courier_notes) }}</textarea>
                                    </div>
                                </div>
                            @endunless

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="orderStatusNotify" name="notify" value="1" checked>
                                <label class="form-check-label small" for="orderStatusNotify">Email the customer on status change</label>
                            </div>

                            <button class="btn btn-primary w-100" type="submit" id="saveUnifiedStatusBtn">
                                <i class="bx bx-save me-1" aria-hidden="true"></i>Save Changes
                            </button>
                            <div class="form-text mt-2">Cancelling puts the items back in stock.</div>
                        </form>
                    </section>
                @endif

                @if ($isPickup)
                    <section class="card adm-panel" aria-labelledby="orderPickupTitle">
                        <h2 class="adm-panel-title mb-2 d-flex align-items-center gap-1" id="orderPickupTitle">
                            <i class="bx bx-store" style="color: #FF7424;" aria-hidden="true"></i><span>Pickup Store Location</span>
                        </h2>
                        @if ($order->pickup_store_name)
                            <div class="fw-semibold text-dark mb-1">{{ $order->pickup_store_name }}</div>
                            @if ($order->pickup_store_address)
                                <div class="small text-muted mb-2">{{ $order->pickup_store_address }}</div>
                            @endif
                            @if ($order->pickupMapUrl())
                                <a href="{{ $order->pickupMapUrl() }}" target="_blank" rel="noopener" class="btn btn-sm btn-secondary adm-no-print">
                                    <i class="bx bx-map-pin me-1" aria-hidden="true"></i>Open in Google Maps
                                </a>
                            @endif
                        @else
                            <p class="adm-panel-note mb-0">Customer will collect this order from your store.</p>
                        @endif
                    </section>
                @elseif (! ($canUpdate && $placed))
                    <section class="card adm-panel" aria-labelledby="orderTrackingTitle">
                        <h2 class="adm-panel-title mb-2" id="orderTrackingTitle">Courier &amp; Tracking</h2>
                        @if ($order->hasTracking())
                            <dl class="adm-order-facts mb-0">
                                @if ($order->courier_name)<div><dt>Courier</dt><dd>{{ $order->courier_name }}</dd></div>@endif
                                @if ($order->tracking_number)<div><dt>Tracking #</dt><dd>{{ $order->tracking_number }}</dd></div>@endif
                                @if ($order->courier_tracking_url)<div><dt>Track URL</dt><dd><a href="{{ $order->courier_tracking_url }}" target="_blank" rel="noopener">Open tracking</a></dd></div>@endif
                                @if ($order->courier_notes)<div><dt>Details</dt><dd>{{ $order->courier_notes }}</dd></div>@endif
                            </dl>
                        @else
                            <p class="adm-panel-note mb-0">No courier tracking details recorded.</p>
                        @endif
                    </section>
                @endif
            </div>
        </div>
        </div>{{-- /.adm-screen-only --}}
    </div>

    @if ($canUpdate && $next)
        @php
            $nextTargetLabel = $orderStatusLabels[$next[0]] ?? (\App\Models\Order::STATUS_LABELS[$next[0]] ?? $next[0]);
            $needsPrepayVerification = $order->requiresPaymentBeforeFulfillment() && ! $order->isPaid();
            $needsCodPaymentPrompt = $order->isCashOnDelivery() && $next[0] === 'delivered' && ! $order->isPaid();
        @endphp
        <div class="modal fade" id="nextStep" tabindex="-1" aria-labelledby="nextStepTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content js-courier-form" method="POST" action="{{ route('orders.status', $order->order_uuid) }}">
                    @csrf
                    <input type="hidden" name="order_status" value="{{ $next[0] }}">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="nextStepTitle">{{ $next[1] }}?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">Order {{ $order->orderNumber() }} for {{ $order->customerName() }} will show as <strong>{{ strtolower($nextTargetLabel) }}</strong> on their account.</p>

                        @if ($needsPrepayVerification)
                            <div class="p-3 mb-3" style="background: #FAFAFA; border: 1px solid #E4E4E7; border-left: 3px solid #FF7424; border-radius: 10px;">
                                <div class="fw-semibold small d-flex align-items-center gap-1 mb-1" style="color: #17171A;">
                                    <i class="bx bx-shield-quarter" style="color: #FF7424; font-size: 16px;" aria-hidden="true"></i>
                                    <span>Payment Verification Required</span>
                                </div>
                                <p class="small mb-2" style="color: #52525B;">
                                    This {{ $order->isDirectPayment() ? 'Direct Bank Transfer' : ($order->paymentLabel() ?: 'prepaid') }} order is not marked as Paid yet. Confirm payment before proceeding.
                                </p>
                                <label class="d-flex align-items-center gap-2 p-2 bg-white mb-0" style="border: 1px solid #E4E4E7; border-radius: 8px; cursor: pointer;">
                                    <input class="form-check-input m-0" type="checkbox" id="nextStepConfirmPaid" name="payment_status" value="paid" required>
                                    <span class="small fw-semibold" style="color: #17171A;">I have verified the payment — mark as Paid</span>
                                </label>
                            </div>
                        @elseif ($needsCodPaymentPrompt)
                            <div class="p-3 mb-3" style="background: #FAFAFA; border: 1px solid #E4E4E7; border-left: 3px solid #FF7424; border-radius: 10px;">
                                <div class="fw-semibold small d-flex align-items-center gap-1 mb-1" style="color: #17171A;">
                                    <i class="bx bx-money" style="color: #FF7424; font-size: 16px;" aria-hidden="true"></i>
                                    <span>COD Payment Status (Required)</span>
                                </div>
                                <p class="small mb-2" style="color: #52525B;">
                                    Confirm whether cash payment was collected on {{ $isPickup ? 'pickup' : 'delivery' }}:
                                </p>
                                <div class="d-flex flex-column gap-2">
                                    <label class="d-flex align-items-center gap-2 p-2 bg-white mb-0" style="border: 1px solid #E4E4E7; border-radius: 8px; cursor: pointer;">
                                        <input class="form-check-input m-0" type="radio" name="payment_status" value="paid" required>
                                        <span class="small fw-semibold" style="color: #17171A;">Paid — Cash collected</span>
                                    </label>
                                    <label class="d-flex align-items-center gap-2 p-2 bg-white mb-0" style="border: 1px solid #E4E4E7; border-radius: 8px; cursor: pointer;">
                                        <input class="form-check-input m-0" type="radio" name="payment_status" value="pending" required>
                                        <span class="small" style="color: #52525B;">Not paid yet</span>
                                    </label>
                                </div>
                            </div>
                        @endif

                        @unless ($isPickup)
                            <div class="p-3 mb-3" style="background: #FAFAFA; border: 1px solid #E4E4E7; border-radius: 10px;">
                                <div class="fw-semibold small d-flex align-items-center gap-1 mb-2" style="color: #17171A;">
                                    <i class="bx bx-package" style="color: #52525B; font-size: 16px;" aria-hidden="true"></i>
                                    <span>Courier &amp; Tracking Details</span>
                                    <span class="fw-normal text-muted">(Optional)</span>
                                </div>
                                <div class="mb-2">
                                    <select name="courier_id" class="form-select form-select-sm bg-white js-courier-select" style="border-color: #E4E4E7;">
                                        <option value="">Select Courier</option>
                                        @foreach ($couriers as $c)
                                            <option value="{{ $c->id }}"
                                                data-name="{{ $c->name }}"
                                                data-url="{{ $c->tracking_url }}"
                                                data-notes="{{ trim($c->notes . ($c->phone ? ' · Tel: ' . $c->phone : '')) }}"
                                                @selected((int) $order->courier_id === (int) $c->id)>
                                                {{ $c->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <input type="text" name="courier_name" class="form-control form-control-sm bg-white js-courier-name" style="border-color: #E4E4E7;" value="{{ $order->courier_name }}" maxlength="120" placeholder="Courier name">
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="tracking_number" class="form-control form-control-sm bg-white" style="border-color: #E4E4E7;" value="{{ $order->tracking_number }}" maxlength="120" placeholder="Tracking number">
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <input type="url" name="courier_tracking_url" class="form-control form-control-sm bg-white js-courier-url" style="border-color: #E4E4E7;" value="{{ $order->courier_tracking_url }}" maxlength="255" placeholder="Tracking page URL (https://...)">
                                </div>
                                <div>
                                    <input type="text" name="courier_notes" class="form-control form-control-sm bg-white js-courier-notes" style="border-color: #E4E4E7;" value="{{ $order->courier_notes }}" maxlength="500" placeholder="Optional delivery details / courier contact">
                                </div>
                            </div>
                        @endunless

                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="nextStepNotify" name="notify" value="1" @checked($email) @disabled(! $email)>
                            <label class="form-check-label" for="nextStepNotify">Email &amp; notify the customer{{ $email ? ' at '.$email : ' (no email address on this order)' }}</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Not now</button>
                        <button type="submit" class="btn btn-primary">{{ $next[1] }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        (function () {
            document.querySelectorAll('.js-courier-form').forEach(function (form) {
                const sel = form.querySelector('.js-courier-select');
                if (!sel) return;
                sel.addEventListener('change', function () {
                    const opt = sel.options[sel.selectedIndex];
                    const nameEl = form.querySelector('.js-courier-name');
                    const urlEl = form.querySelector('.js-courier-url');
                    const notesEl = form.querySelector('.js-courier-notes');
                    if (opt && opt.value) {
                        if (nameEl) nameEl.value = opt.dataset.name || '';
                        if (urlEl) urlEl.value = opt.dataset.url || '';
                        if (notesEl) notesEl.value = opt.dataset.notes || '';
                    }
                });
            });

            // Unified Order & Payment Status live guard
            const unifiedForm = document.getElementById('unifiedStatusForm');
            const paySel = document.getElementById('orderPaymentField');
            const statusSel = document.getElementById('orderStatusField');
            const prepayWarn = document.getElementById('prepayVerifyWarning');
            const codNotice = document.getElementById('codDeliveryNotice');
            const saveBtn = document.getElementById('saveUnifiedStatusBtn');
            const quickPaidBtn = document.getElementById('quickMarkPaidBtn');
            const quickCodPaidBtn = document.getElementById('quickCodPaidBtn');

            if (unifiedForm && paySel && statusSel) {
                const isCod = unifiedForm.dataset.isCod === '1';

                const syncGuard = () => {
                    const payVal = paySel.value;
                    const statusVal = statusSel.value;
                    const isFulfilling = statusVal === 'shipped' || statusVal === 'delivered';

                    const blockPrepay = !isCod && isFulfilling && payVal !== 'paid';
                    const showCodCheck = isCod && statusVal === 'delivered' && payVal !== 'paid';

                    if (prepayWarn) prepayWarn.classList.toggle('d-none', !blockPrepay);
                    if (codNotice) codNotice.classList.toggle('d-none', !showCodCheck);
                    if (saveBtn) saveBtn.disabled = blockPrepay;
                    const floatingSave = document.querySelector('.adm-unsaved button[form="unifiedStatusForm"]');
                    if (floatingSave) floatingSave.disabled = blockPrepay;
                };

                paySel.addEventListener('change', syncGuard);
                statusSel.addEventListener('change', syncGuard);

                quickPaidBtn?.addEventListener('click', () => {
                    paySel.value = 'paid';
                    paySel.dispatchEvent(new Event('change', { bubbles: true }));
                });
                quickCodPaidBtn?.addEventListener('click', () => {
                    paySel.value = 'paid';
                    paySel.dispatchEvent(new Event('change', { bubbles: true }));
                });

                syncGuard();
                setTimeout(syncGuard, 50);
            }
        })();
    </script>

    @if ($canUpdate && $placed && ! $order->isCancelled())
        <div class="modal fade" id="cancelOrder" tabindex="-1" aria-labelledby="cancelOrderTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('orders.status', $order->order_uuid) }}">
                    @csrf
                    <input type="hidden" name="order_status" value="cancelled">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="cancelOrderTitle">Cancel order {{ $order->orderNumber() }}?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Its items go back in stock.{{ $order->isPaid() ? ' It was paid, so refund the customer through the payment provider.' : '' }}</p>
                        <label class="form-label" for="cancelReason">Reason <span class="adm-product-meta">(optional, shown in the email)</span></label>
                        <textarea class="form-control mb-3" id="cancelReason" name="cancellation_reason" rows="3" maxlength="500"></textarea>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="cancelNotify" name="notify" value="1" @checked($email) @disabled(! $email)>
                            <label class="form-check-label" for="cancelNotify">Email the customer</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep order</button>
                        <button type="submit" class="btn btn-danger">Cancel order</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($canDelete)
        <div class="modal fade" id="deleteOrder" tabindex="-1" aria-labelledby="deleteOrderTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('orders.destroy', $order->order_uuid) }}">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="deleteOrderTitle">Delete order {{ $order->orderNumber() }}?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body"><p class="mb-0">The card payment for this order was never finished, so nothing was sold. This cannot be undone.</p></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep it</button>
                        <button type="submit" class="btn btn-danger">Delete order</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    @if ($canUpdate && $placed)
        @push('scripts')
            <script src="{{ asset('assets/js/admin-forms.js') }}?v={{ filemtime(public_path('assets/js/admin-forms.js')) }}"></script>
        @endpush
    @endif
</x-app-layout>

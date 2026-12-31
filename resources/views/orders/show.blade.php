@push('title')
    Order {{ $order->orderNumber() }}
@endpush

@php
    // Each order shows in the currency it was paid in.
    $money = fn ($value) => $order->money($value);
    $status = $order->statusKey();
    $statusLabel = $status === 'pending' ? 'To ship' : $order->statusLabel();
    $badge = ['pending' => 'bg-warning', 'shipped' => 'bg-info', 'delivered' => 'bg-success', 'cancelled' => 'bg-secondary'][$status];
    $canUpdate = auth()->user()->can('update_order_management');
    $canDelete = auth()->user()->can('delete_order_management') && ! $order->isPlaced();
    $placed = $order->isPlaced();
    // The next step for an order on its way, as one clear button.
    $next = $placed ? ['pending' => ['shipped', 'Mark as shipped', 'bx-package'], 'shipped' => ['delivered', 'Mark as delivered', 'bx-check-circle']][$status] ?? null : null;
    $info = $order->customerInfo;
    $email = $order->customerEmail();
    $history = collect([['label' => 'Order placed', 'by' => null, 'at' => $order->created_at]])
        ->when($order->payment_completed_at, fn ($items) => $items->push(['label' => 'Payment received', 'by' => null, 'at' => $order->payment_completed_at]))
        ->merge($order->logs->map(fn ($log) => [
            'label' => 'Marked as '.(\App\Models\Order::STATUS_LABELS[collect(\App\Models\Order::STATUS_VALUES)->search(fn ($values) => in_array(strtolower((string) $log->status), $values, true)) ?: 'pending'] ?? $log->status),
            'by' => $log->user?->name,
            'at' => $log->created_at,
        ]))
        ->sortByDesc('at')
        ->values();
@endphp

<x-app-layout>

    <div class="adm-page adm-order-page">
        {{-- Print-only Invoice Brand Header (Uses Email Template Branding Colors) --}}
        @php
            $invHeaderBg = brand()->emailHeaderBg();
            $invHeaderText = brand()->emailHeaderText();
            $invAccent = brand()->emailAccentColor();
        @endphp
        <style>
            @media print {
                .adm-print-header {
                    background: {{ $invHeaderBg }} !important;
                    color: {{ $invHeaderText }} !important;
                    border-top: 0 !important;
                    border-radius: 12px !important;
                    padding: 18px 22px !important;
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
                .adm-print-site-name,
                .adm-print-contact,
                .adm-print-doc-meta {
                    color: {{ $invHeaderText }} !important;
                }
                .adm-print-doc-label {
                    background: {{ $invAccent }} !important;
                    color: #FFFFFF !important;
                    padding: 4px 12px !important;
                    border-radius: 999px !important;
                    display: inline-block !important;
                }
                .adm-order-sum .is-total dd,
                .adm-order-item-num {
                    color: {{ $invAccent }} !important;
                }
                .adm-print-footer {
                    border-top: 2px solid {{ $invAccent }} !important;
                }
            }
        </style>
        <div class="adm-print-header">
            <div class="adm-print-brand">
                @if (brand()->logoUrl())
                    <img src="{{ brand()->logoUrl() }}" alt="{{ brand()->siteName() }}" class="adm-print-logo">
                @endif
                <div>
                    <div class="adm-print-site-name">{{ brand()->siteName() }}</div>
                    @if ($config && ($config->support_email || $config->support_phone))
                        <div class="adm-print-contact">
                            {{ collect([$config->support_email, $config->support_phone])->filter()->implode(' · ') }}
                        </div>
                    @endif
                </div>
            </div>
            <div class="adm-print-doc">
                <div class="adm-print-doc-label">INVOICE</div>
                <div class="adm-print-doc-meta">{{ $order->invoiceNumber() }} &bull; Order {{ $order->orderNumber() }} · {{ $order->created_at->format('j M Y') }}</div>
            </div>
        </div>

        <header class="adm-page-head">
            <div>
                <a class="adm-back adm-no-print" href="{{ route('orders') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Orders</a>
                <div class="adm-order-title">
                    <h1 class="adm-page-title">Order {{ $order->orderNumber() }}</h1>
                    <div class="text-muted">Invoice {{ $order->invoiceNumber() }}</div>
                    <span class="badge {{ $badge }}">{{ $statusLabel }}</span>
                    <span class="badge {{ $order->isPaid() ? 'bg-success' : 'bg-warning' }}">{{ $order->isPaid() ? 'Paid' : 'Not paid' }}</span>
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
                <section class="card adm-panel" aria-labelledby="orderItemsTitle">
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
                        <h2 class="adm-panel-title" id="orderPaymentTitle">Payment</h2>
                        @if ($canUpdate && $placed && ! $order->isDirectPayment())
                            <form class="adm-no-print" method="POST" action="{{ route('orders.payment', $order->order_uuid) }}">
                                @csrf
                                <input type="hidden" name="payment_status" value="{{ $order->isPaid() ? 'pending' : 'paid' }}">
                                <button class="btn btn-sm {{ $order->isPaid() ? 'btn-danger' : 'btn-primary' }}" type="submit">
                                    {{ $order->isPaid() ? 'Mark as not paid' : 'Mark as paid' }}
                                </button>
                            </form>
                        @endif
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

                    @if ($order->isDirectPayment() && $canUpdate && $placed)
                        <form class="adm-no-print mt-3 pt-3 border-top" method="POST" action="{{ route('orders.payment', $order->order_uuid) }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="paymentRemarksField">Admin Remarks</label>
                                <textarea class="form-control @error('payment_remarks') is-invalid @enderror" id="paymentRemarksField" name="payment_remarks"
                                    rows="2" maxlength="1000" placeholder="Add verification note, bank statement match, or remarks...">{{ old('payment_remarks', $order->payment_remarks) }}</textarea>
                                @error('payment_remarks')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="d-flex flex-wrap gap-2 justify-content-end">
                                @if ($order->isPaid())
                                    <button class="btn btn-sm btn-danger" type="submit" name="payment_status" value="pending">
                                        Mark as not paid
                                    </button>
                                    <button class="btn btn-sm btn-primary" type="submit" name="payment_status" value="paid">
                                        <i class="bx bx-save me-1" aria-hidden="true"></i>Update remarks
                                    </button>
                                @else
                                    <button class="btn btn-sm btn-secondary" type="submit" name="payment_status" value="pending">
                                        Save remarks
                                    </button>
                                    <button class="btn btn-sm btn-primary" type="submit" name="payment_status" value="paid">
                                        <i class="bx bx-check-circle me-1" aria-hidden="true"></i>Confirm payment
                                    </button>
                                @endif
                            </div>
                        </form>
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
                <section class="card adm-panel" aria-labelledby="orderCustomerTitle">
                    <h2 class="adm-panel-title mb-3" id="orderCustomerTitle">Customer</h2>
                    <p class="adm-order-name mb-1">{{ $order->customerName() }}</p>
                    @if ($customerOrders > 0)
                        <p class="adm-product-meta mb-3">{{ $customerOrders }} {{ Str::plural('order', $customerOrders) }} placed</p>
                    @endif
                    <ul class="adm-order-contact">
                        @if ($email)
                            <li><i class="bx bx-envelope" aria-hidden="true"></i><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                        @endif
                        @if ($info?->phone)
                            <li><i class="bx bx-phone" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $info->phone) }}">{{ $info->phone }}</a></li>
                        @endif
                    </ul>
                    @if ($order->user?->hasRole('user'))
                        @can('view_customer_management')
                            <a class="adm-panel-link adm-no-print" href="{{ route('customers.show', $order->user_id) }}">View customer</a>
                        @endcan
                    @endif
                </section>

                <section class="card adm-panel" aria-labelledby="orderAddressTitle">
                    <h2 class="adm-panel-title mb-3" id="orderAddressTitle">Shipping address</h2>
                    @if ($info)
                        <address class="adm-order-address mb-0">
                            {{ $order->customerName() }}<br>
                            {{ $info->address }}<br>
                            {{ collect([$info->city, $info->state, $info->zip])->filter()->implode(' ') }}<br>
                            {{ $info->countryName() }}
                        </address>
                    @else
                        <p class="adm-panel-note mb-0">No address was saved with this order.</p>
                    @endif
                </section>

                {{-- Optional Courier & Tracking Section --}}
                <section class="card adm-panel" aria-labelledby="orderTrackingTitle">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="adm-panel-title mb-0" id="orderTrackingTitle">Courier &amp; Tracking</h2>
                        @can('view_courier_management')
                            <a href="{{ route('couriers.index') }}" class="small adm-no-print">Manage couriers</a>
                        @endcan
                    </div>
                    <p class="adm-panel-note mt-0 mb-3 adm-no-print">Optional. Shown to the customer on their order profile &amp; status emails when filled.</p>

                    @if ($canUpdate && $placed)
                        <form method="POST" action="{{ route('orders.tracking', $order->order_uuid) }}" class="adm-no-print js-courier-form">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small mb-1">Select Configured Courier</label>
                                <select name="courier_id" class="form-select form-select-sm js-courier-select">
                                    <option value="">— Custom / None —</option>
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
                            <div class="mb-2">
                                <label class="form-label small mb-1">Courier Name</label>
                                <input type="text" name="courier_name" class="form-control form-control-sm js-courier-name" value="{{ old('courier_name', $order->courier_name) }}" maxlength="120" placeholder="e.g., Domex Courier">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small mb-1">Tracking Number</label>
                                <input type="text" name="tracking_number" class="form-control form-control-sm" value="{{ old('tracking_number', $order->tracking_number) }}" maxlength="120" placeholder="Waybill / Tracking #">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small mb-1">Courier Tracking Page URL</label>
                                <input type="url" name="courier_tracking_url" class="form-control form-control-sm js-courier-url" value="{{ old('courier_tracking_url', $order->courier_tracking_url) }}" maxlength="255" placeholder="https://...">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small mb-1">Relevant Details / Notes</label>
                                <textarea name="courier_notes" class="form-control form-control-sm js-courier-notes" rows="2" maxlength="500" placeholder="Delivery notes or courier phone">{{ old('courier_notes', $order->courier_notes) }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-secondary w-100">Save Courier Details</button>
                        </form>
                    @elseif ($order->hasTracking())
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

                @if ($canUpdate && $placed)
                    <section class="card adm-panel adm-no-print" aria-labelledby="orderStatusTitle">
                        <h2 class="adm-panel-title mb-1" id="orderStatusTitle">Change status</h2>
                        <p class="adm-panel-note mt-0 mb-3">To correct a mistake. Cancelling puts the items back in stock.</p>
                        <form method="POST" action="{{ route('orders.status', $order->order_uuid) }}">
                            @csrf
                            <label class="visually-hidden" for="orderStatusField">Status</label>
                            <select class="form-select mb-3 @error('order_status') is-invalid @enderror" id="orderStatusField" name="order_status">
                                @foreach ($statuses as $key => $label)
                                    <option value="{{ $key }}" @selected($status === $key)>{{ $key === 'pending' ? 'To ship (processing)' : $label }}</option>
                                @endforeach
                            </select>
                            @error('order_status')
                                <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                            @enderror
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="orderStatusNotify" name="notify" value="1" checked>
                                <label class="form-check-label" for="orderStatusNotify">Email the customer</label>
                            </div>
                            <button class="btn btn-secondary w-100" type="submit">Save status</button>
                        </form>
                    </section>
                @endif
            </div>
        </div>

        {{-- Print-only Invoice Footer --}}
        <footer class="adm-print-footer">
            <span>© {{ now()->year }} {{ brand()->siteName() }}. All rights reserved.</span>
            @include('layouts.partials.credit')
        </footer>
    </div>

    @if ($canUpdate && $next)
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
                        <p class="mb-3">Order {{ $order->orderNumber() }} for {{ $order->customerName() }} will show as <strong>{{ strtolower(\App\Models\Order::STATUS_LABELS[$next[0]]) }}</strong> on their account.</p>

                        <div class="p-3 rounded border bg-light mb-3">
                            <div class="fw-semibold small mb-2">Courier &amp; Tracking Details (Optional)</div>
                            <div class="mb-2">
                                <select name="courier_id" class="form-select form-select-sm js-courier-select">
                                    <option value="">— Select Courier (auto-fills details) —</option>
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
                                    <input type="text" name="courier_name" class="form-control form-control-sm js-courier-name" value="{{ $order->courier_name }}" maxlength="120" placeholder="Courier name">
                                </div>
                                <div class="col-6">
                                    <input type="text" name="tracking_number" class="form-control form-control-sm" value="{{ $order->tracking_number }}" maxlength="120" placeholder="Tracking number">
                                </div>
                            </div>
                            <div class="mb-2">
                                <input type="url" name="courier_tracking_url" class="form-control form-control-sm js-courier-url" value="{{ $order->courier_tracking_url }}" maxlength="255" placeholder="Tracking page URL (https://...)">
                            </div>
                            <div>
                                <input type="text" name="courier_notes" class="form-control form-control-sm js-courier-notes" value="{{ $order->courier_notes }}" maxlength="500" placeholder="Optional delivery details / courier contact">
                            </div>
                        </div>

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
</x-app-layout>

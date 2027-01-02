@php
    $orderSearch = $orderSearch ?? '';
    $statusBadges = [
        'pending' => 'background:#FEF3C7;color:#B45309;',
        'shipped' => 'background:#DBEAFE;color:#1D4ED8;',
        'delivered' => 'background:#DCFCE7;color:#15803D;',
        'cancelled' => 'background:#F3F4F6;color:#4B5563;',
    ];
@endphp

<div class="sf-account-card">
    <div class="sf-orders-head">
        <h3 class="sf-account-title mb-0">Your Orders</h3>
        @if ($orderCount > 0)
            <form class="sf-order-search" method="GET" action="{{ route('my.orders') }}" role="search">
                @if ($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <div class="sf-order-search-box">
                    <i class="fa-solid fa-magnifying-glass sf-order-search-ico" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ $orderSearch }}" placeholder="Search order #, product, tracking..." aria-label="Search your orders">
                    @if ($orderSearch !== '')
                        <a href="{{ route('my.orders', array_filter(['status' => $status])) }}" class="sf-order-search-clear" title="Clear search" aria-label="Clear search">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    @endif
                    <button type="submit" class="sf-order-search-btn">Search</button>
                </div>
            </form>
        @endif
    </div>

    @if ($orderCount > 0)
        <ul class="sf-order-filter" aria-label="Filter orders by status">
            <li><a class="{{ $status ? '' : 'is-active' }}" href="{{ route('my.orders', array_filter(['q' => $orderSearch !== '' ? $orderSearch : null])) }}" @unless ($status) aria-current="true" @endunless>All Orders</a></li>
            @foreach (\App\Models\Order::STATUS_LABELS as $key => $label)
                <li><a class="{{ $status === $key ? 'is-active' : '' }}" href="{{ route('my.orders', array_filter(['status' => $key, 'q' => $orderSearch !== '' ? $orderSearch : null])) }}" @if ($status === $key) aria-current="true" @endif>{{ $label }}</a></li>
            @endforeach
        </ul>
    @endif

    @if ($orders->isEmpty())
        <div class="sf-shop-empty">
            <span class="sf-shop-empty-icon">@include('layouts.partials.sf-icon', ['name' => 'bag'])</span>
            @if ($orderCount > 0)
                <h4>No matching orders</h4>
                <p>{{ $orderSearch !== '' ? 'No orders matched "' . $orderSearch . '".' : 'You have no orders with this status.' }}</p>
                <a class="sf-order-btn" href="{{ route('my.orders') }}">Show All Orders</a>
            @else
                <h4>No orders yet</h4>
                <p>When you place an order, you can follow it here.</p>
                <a class="sf-order-btn" href="{{ route('search') }}">Start Shopping</a>
            @endif
        </div>
    @else
        <table class="sf-orders-table">
            <thead>
                <tr>
                    <th scope="col">Order</th>
                    <th scope="col">Date</th>
                    <th scope="col">Status</th>
                    <th scope="col">Total</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    @php
                        $itemCount = $order->orderItems->sum('quantity');
                        $stKey = $order->statusKey();
                        $stStyle = $statusBadges[$stKey] ?? 'background:#F3F4F6;color:#4B5563;';
                    @endphp
                    <tr class="sf-orders-row">
                        <td data-label="Order">
                            <span class="fw-semibold" style="color: var(--sf-dark, #160E4B);">{{ $order->orderNumber() }}</span>
                            @if ($order->isGift())
                                <span class="badge ms-1" style="background: #FEEDF7; color: var(--sf-primary, #F82BA9); font-size: 10px;">Gift</span>
                            @elseif ($order->isStorePickup())
                                <span class="badge ms-1" style="background: #E0F2FE; color: #0369A1; font-size: 10px;">Pickup</span>
                            @endif
                        </td>
                        <td data-label="Date">{{ $order->created_at->format('j M Y') }}</td>
                        <td data-label="Status">
                            <span class="sf-status-chip" style="{{ $stStyle }}">{{ $order->statusLabel() }}</span>
                        </td>
                        <td data-label="Total">
                            <strong>{{ $order->money($order->total_amount) }}</strong>
                            <span class="text-muted small">({{ $itemCount }} {{ \Illuminate\Support\Str::plural('item', $itemCount) }})</span>
                        </td>
                        <td class="is-action">
                            <button class="sf-text-btn" type="button" data-sf-order-toggle aria-expanded="false" aria-controls="sfOrder{{ $order->order_uuid }}">View</button>
                        </td>
                    </tr>
                    <tr class="sf-orders-detail" id="sfOrder{{ $order->order_uuid }}" hidden>
                        <td colspan="5">
                            @include('layouts.partials.order-lines', ['order' => $order])

                            @if ($order->statusKey() === 'delivered')
                                <div class="p-3 mb-3 rounded-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: #FEEDF7; border: 1px solid rgba(248,43,169,0.2);">
                                    <span class="small fw-semibold" style="color: #160E4B;">
                                        <i class="fa-solid fa-star me-1" style="color: #FBA707;"></i>Your order was delivered! Share your feedback by rating your purchased items above.
                                    </span>
                                </div>
                            @endif

                            @if ($order->hasTracking())
                                <div class="p-3 mb-3 rounded-3" style="background: #FFF7FC; border: 1px solid rgba(248,43,169,0.2);">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <div class="small">
                                            <strong style="color: #160E4B;"><i class="fa-solid fa-truck-fast me-1" style="color: #F82BA9;"></i>Courier &amp; Tracking:</strong>
                                            @if ($order->courier_name)<span class="ms-1">{{ $order->courier_name }}</span>@endif
                                            @if ($order->tracking_number)<span class="ms-2">Tracking #: <strong style="color: #F82BA9;">{{ $order->tracking_number }}</strong></span>@endif
                                            @if ($order->courier_notes)<div class="text-muted mt-1">{{ $order->courier_notes }}</div>@endif
                                        </div>
                                        @if ($order->courier_tracking_url)
                                            <a href="{{ $order->courier_tracking_url }}" target="_blank" rel="noopener" class="theme-btn btn-sm py-1 px-3" style="font-size: 12.5px;">
                                                Track Shipment <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="sf-orders-detail-grid">
                                <div>
                                    <h6>{{ $order->isStorePickup() ? 'Pickup Location' : ($order->isGift() ? 'Recipient Address' : 'Delivery Address') }}</h6>
                                    @if ($order->isStorePickup() && $order->pickup_store_name)
                                        <div class="small">
                                            <strong style="color: var(--sf-dark, #160E4B);">{{ $order->pickup_store_name }}</strong>
                                            @if ($order->pickup_store_address)
                                                <div class="text-muted mt-1">{{ $order->pickup_store_address }}</div>
                                            @endif
                                            @if ($order->pickupMapUrl())
                                                <a href="{{ $order->pickupMapUrl() }}" target="_blank" rel="noopener" class="fw-semibold text-decoration-none d-inline-block mt-2" style="color: var(--sf-primary, #F82BA9);">
                                                    <i class="fa-solid fa-location-dot me-1"></i>View on Map
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        @include('layouts.partials.order-address', ['order' => $order])
                                    @endif
                                </div>
                                <div>
                                    <h6>Progress</h6>
                                    @include('layouts.partials.order-steps', ['order' => $order])
                                </div>
                                <div>
                                    <h6>Order Summary</h6>
                                    @include('layouts.partials.order-totals', ['order' => $order])
                                    <div class="mt-3 pt-2 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        @if ($order->isPaid())
                                            <span class="badge" style="background: #DCFCE7; color: #15803D;"><i class="fa-solid fa-circle-check me-1"></i>Payment Confirmed</span>
                                        @else
                                            <span class="badge" style="background: #FEF3C7; color: #B45309;">Payment {{ ucfirst((string) $order->payment_status) }}</span>
                                        @endif
                                        <a href="{{ route('my.orders.receipt', $order->invoice_uuid) }}" target="_blank" rel="noopener" class="small fw-semibold text-decoration-none" style="color: #F82BA9;">
                                            <i class="fa-solid fa-receipt me-1"></i>Invoice {{ $order->invoiceNumber() }}
                                        </a>
                        @if ($order->isPaid())
                            <a href="{{ route('my.orders.receipt', $order->receipt_uuid) }}" target="_blank" rel="noopener" class="small fw-semibold text-decoration-none" style="color: #F82BA9;">
                                            <i class="fa-solid fa-receipt me-1"></i>View Receipt
                                        </a>
                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $orders->links('components.pagination') }}
    @endif
</div>

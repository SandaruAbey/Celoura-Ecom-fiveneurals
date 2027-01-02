@extends('layouts.home')

@section('content')
    @php
        $placed = $order->payment_status === 'paid' || $order->payment_option === 'cash_on_delivery';
        $itemCount = $order->orderItems->sum('quantity');
    @endphp

    <main class="main">
        @include('layouts.partials.page-crumbs', ['trail' => ['My Orders' => route('my.orders'), 'Order ' . $order->orderNumber() => null]])

        <div class="container mb-80 mt-40">
            <div class="mb-30">
                <h1 class="heading-2 mb-10">{{ $placed ? 'Thank you for your order' : 'Your payment is not complete' }}</h1>
                <h6 class="text-body">
                    @if ($placed)
                        Your order <span class="text-brand">{{ $order->orderNumber() }}</span> has been received. We will email you when it ships.
                    @else
                        Order <span class="text-brand">{{ $order->orderNumber() }}</span> is not confirmed until we have your payment.
                    @endif
                </h6>
            </div>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="border p-md-4 p-3 border-radius-15 mb-25">
                        <h4 class="mb-20">Order Details</h4>
                        <div class="row g-3">
                            <div class="col-sm-4">
                                <span class="font-xs text-muted d-block">Order number</span>
                                <strong class="text-heading">{{ $order->orderNumber() }}</strong>
                            </div>
                            <div class="col-sm-4">
                                <span class="font-xs text-muted d-block">Date</span>
                                <strong class="text-heading">{{ $order->created_at->format('j F Y') }}</strong>
                            </div>
                            <div class="col-sm-4">
                                <span class="font-xs text-muted d-block">Status</span>
                                <strong class="text-brand">{{ $order->statusLabel() }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="font-xs text-muted d-block">Email</span>
                                <strong class="text-heading">{{ auth()->user()->email }}</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="font-xs text-muted d-block">Order Type</span>
                                <strong class="text-heading">{{ $order->orderTypeLabel() }}</strong>
                                @if ($order->isGift() && $order->gift_anonymous)
                                    <span class="badge bg-warning text-dark ms-1">Anonymous</span>
                                @endif
                            </div>
                            @if ($order->isGift())
                                <div class="col-12 pt-2 border-top">
                                    <span class="font-xs text-muted d-block">Sender's Information</span>
                                    <strong class="text-heading">{{ $order->giftSenderName() }}</strong>
                                    @if ($order->gift_sender_phone)<span class="text-muted"> · {{ $order->gift_sender_phone }}</span>@endif
                                    @if ($order->gift_sender_email)<span class="text-muted"> · {{ $order->gift_sender_email }}</span>@endif
                                    @if ($order->gift_message)
                                        <div class="font-sm text-muted fst-italic mt-1">"{{ $order->gift_message }}"</div>
                                    @endif
                                </div>
                            @endif
                            @if ($order->isStorePickup() && $order->pickup_store_name)
                                <div class="col-12 pt-2 border-top">
                                    <span class="font-xs text-muted d-block">Pickup Store</span>
                                    <strong class="text-heading">{{ $order->pickup_store_name }}</strong>
                                    @if ($order->pickup_store_address)
                                        <div class="font-sm text-muted mt-1">{{ $order->pickup_store_address }}</div>
                                    @endif
                                    @if ($order->pickupMapUrl())
                                        <a href="{{ $order->pickupMapUrl() }}" target="_blank" rel="noopener" class="small fw-semibold text-decoration-none d-inline-block mt-1" style="color: var(--sf-primary, #F82BA9);">
                                            <i class="fa-solid fa-location-dot me-1"></i>View Store Location on Map
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="border p-md-4 p-3 border-radius-15 h-100">
                                <h5 class="mb-15">{{ $order->isGift() ? 'Recipient Delivery Address' : ($order->isStorePickup() ? 'Pickup Contact' : 'Delivery Address') }}</h5>
                                @include('layouts.partials.order-address', ['order' => $order])
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border p-md-4 p-3 border-radius-15 h-100">
                                <h5 class="mb-15">Progress</h5>
                                @include('layouts.partials.order-steps', ['order' => $order])
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="border p-md-4 p-3 border-radius-15 mb-20">
                        <div class="d-flex justify-content-between align-items-center mb-15">
                            <h4 class="mb-0">Your Order</h4>
                            <span class="font-sm text-muted">{{ $itemCount }} {{ \Illuminate\Support\Str::plural('item', $itemCount) }}</span>
                        </div>
                        <div class="divider-2 mb-15"></div>
                        @include('layouts.partials.order-lines', ['order' => $order])
                        @include('layouts.partials.order-totals', ['order' => $order])
                    </div>

                    <div class="sf-order-actions d-flex flex-wrap gap-2 no-print">
                        <a class="btn btn-sm" href="{{ route('search') }}">Continue Shopping</a>
                        <a class="sf-order-secondary" href="{{ route('my.orders') }}">View My Orders</a>
                        <a class="sf-order-secondary" href="{{ route('my.orders.receipt', $order->invoice_uuid) }}" target="_blank" rel="noopener"><i class="fa-solid fa-receipt me-1"></i>Invoice {{ $order->invoiceNumber() }}</a>
                        @if ($order->isPaid())
                            <a class="sf-order-secondary" href="{{ route('my.orders.receipt', $order->receipt_uuid) }}" target="_blank" rel="noopener"><i class="fa-solid fa-receipt me-1"></i>View Receipt</a>
                        @endif
                    </div>

                    @if ($order->hasTracking())
                        <div class="border p-3 border-radius-15 mt-20" style="background: #FFF7FC; border-color: rgba(248,43,169,0.22) !important;">
                            <h6 class="mb-2"><i class="fa-solid fa-truck-fast me-1 text-brand"></i>Courier &amp; Tracking</h6>
                            @if ($order->courier_name)<div class="small"><strong>Courier:</strong> {{ $order->courier_name }}</div>@endif
                            @if ($order->tracking_number)<div class="small"><strong>Tracking #:</strong> <span class="text-brand fw-bold">{{ $order->tracking_number }}</span></div>@endif
                            @if ($order->courier_notes)<div class="small text-muted mt-1">{{ $order->courier_notes }}</div>@endif
                            @if ($order->courier_tracking_url)
                                <a href="{{ $order->courier_tracking_url }}" target="_blank" rel="noopener" class="btn btn-sm mt-10">Track Shipment</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </main>
@endsection

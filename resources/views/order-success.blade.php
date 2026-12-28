@extends('layouts.home')

@section('content')
    @php
        $placed = $order->payment_status === 'paid' || $order->payment_option === 'cash_on_delivery';
        $itemCount = $order->orderItems->sum('quantity');
    @endphp

    <main class="main">
        @include('layouts.partials.page-crumbs', ['trail' => ['My Orders' => route('my.orders'), 'Order #' . $order->id => null]])

        <div class="container mb-80 mt-40">
            <div class="mb-30">
                <h1 class="heading-2 mb-10">{{ $placed ? 'Thank you for your order' : 'Your payment is not complete' }}</h1>
                <h6 class="text-body">
                    @if ($placed)
                        Your order <span class="text-brand">#{{ $order->id }}</span> has been received. We will email you when it ships.
                    @else
                        Order <span class="text-brand">#{{ $order->id }}</span> is not confirmed until we have your payment.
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
                                <strong class="text-heading">#{{ $order->id }}</strong>
                            </div>
                            <div class="col-sm-4">
                                <span class="font-xs text-muted d-block">Date</span>
                                <strong class="text-heading">{{ $order->created_at->format('j F Y') }}</strong>
                            </div>
                            <div class="col-sm-4">
                                <span class="font-xs text-muted d-block">Status</span>
                                <strong class="text-brand">{{ $order->statusLabel() }}</strong>
                            </div>
                            <div class="col-12">
                                <span class="font-xs text-muted d-block">Email</span>
                                <strong class="text-heading">{{ auth()->user()->email }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="border p-md-4 p-3 border-radius-15 h-100">
                                <h5 class="mb-15">Delivery Address</h5>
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

                    <div class="d-flex flex-wrap gap-2 no-print">
                        <a class="btn btn-sm" href="{{ route('search') }}">Continue Shopping</a>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('my.orders') }}">View My Orders</a>
                        <button class="btn btn-sm btn-outline-secondary" type="button" onclick="window.print()"><i class="fi-rs-print mr-5"></i>Print receipt</button>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection

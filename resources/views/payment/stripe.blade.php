@extends('layouts.home')

@section('simple-footer', '1')

@section('title', 'Complete Payment')

@section('content')
    <main class="sf-shop-page sf-pay-page">
        <div class="sf-crumbs-bar">
            <div class="sf-container">
                <nav class="sf-shop-crumbs" aria-label="Breadcrumb">
                    <a href="/">@include('layouts.partials.sf-icon', ['name' => 'home'])Home</a>
                    <span class="sf-shop-crumb-sep">@include('layouts.partials.sf-icon', ['name' => 'chevron-right'])</span>
                    <a class="is-plain" href="{{ route('cart') }}">Cart</a>
                    <span class="sf-shop-crumb-sep">@include('layouts.partials.sf-icon', ['name' => 'chevron-right'])</span>
                    <span aria-current="page">Payment</span>
                </nav>
            </div>
        </div>

        <div class="sf-container sf-order-page">
            <div class="sf-pay-box">
                <h1 class="sf-checkout-heading">Complete Your Payment</h1>
                <p class="sf-pay-text">You will be taken to Stripe to complete your payment securely.</p>
                <dl class="sf-order-totals">
                    <div><dt>Order</dt><dd>{{ $order->orderNumber() }}</dd></div>
                    <div class="is-total"><dt>Amount</dt><dd>{{ $order->money($order->total_amount) }}</dd></div>
                </dl>
                <form method="post" action="{{ route('stripe.checkout') }}" id="sfPayForm">
                    @csrf
                    <input type="hidden" name="order_id" value="{{ $order->order_uuid }}">
                <button class="sf-order-btn is-wide" type="submit">Proceed to Payment @include('layouts.partials.sf-icon', ['name' => 'arrow-right'])</button>
                </form>

                <a class="sf-pay-back" href="{{ route('cart') }}">Back to Cart</a>
            </div>
        </div>
    </main>

    <script>
        document.getElementById('sfPayForm').addEventListener('submit', function () {
            const button = this.querySelector('button[type=submit]');
            button.disabled = true;
            button.textContent = 'Redirecting...';
        });
    </script>
@endsection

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
                <p class="sf-pay-text">You will be taken to PayHere to complete your payment securely.</p>
                <dl class="sf-order-totals">
                    <div><dt>Order</dt><dd>#{{ $paymentData['order_id'] }}</dd></div>
                    <div class="is-total"><dt>Amount</dt><dd>{{ $paymentData['currency'] }} {{ number_format($paymentData['amount'], 2) }}</dd></div>
                </dl>
                <form method="post"
                            action="{{ config('services.payhere.mode') === 'live' ? config('services.payhere.live_url') : config('services.payhere.sandbox_url') }}"
                            id="sfPayForm">
                            @csrf

                            <!-- Required Parameters -->
                            <input type="hidden" name="merchant_id" value="{{ $paymentData['merchant_id'] }}">
                            <input type="hidden" name="return_url" value="{{ $paymentData['return_url'] }}">
                            <input type="hidden" name="cancel_url" value="{{ $paymentData['cancel_url'] }}">
                            <input type="hidden" name="notify_url" value="{{ $paymentData['notify_url'] }}">

                            <!-- Order Details -->
                            <input type="hidden" name="order_id" value="{{ $paymentData['order_id'] }}">
                            <input type="hidden" name="items" value="{{ $paymentData['items'] }}">
                            <input type="hidden" name="currency" value="{{ $paymentData['currency'] }}">
                            <input type="hidden" name="amount" value="{{ $paymentData['amount'] }}">

                            <!-- Customer Details -->
                            <input type="hidden" name="first_name" value="{{ $paymentData['first_name'] }}">
                            <input type="hidden" name="last_name" value="{{ $paymentData['last_name'] }}">
                            <input type="hidden" name="email" value="{{ $paymentData['email'] }}">
                            <input type="hidden" name="phone" value="{{ $paymentData['phone'] }}">
                            <input type="hidden" name="address" value="{{ $paymentData['address'] }}">
                            <input type="hidden" name="city" value="{{ $paymentData['city'] }}">
                            <input type="hidden" name="country" value="{{ $paymentData['country'] }}">

                            <!-- Hash -->
                            <input type="hidden" name="hash" value="{{ $paymentData['hash'] }}">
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

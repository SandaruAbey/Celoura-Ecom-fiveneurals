<dl class="sf-order-totals">
    <div><dt>Payment</dt><dd>{{ $order->paymentLabel() }}</dd></div>
    <div><dt>Payment status</dt><dd>{{ ucfirst((string) $order->payment_status) }}</dd></div>
    @if ($order->delivery_option_name)
        <div><dt>Delivery option</dt><dd>{{ $order->delivery_option_name }}</dd></div>
    @endif
    <div><dt>Subtotal</dt><dd>{{ $order->money($order->sub_total_amount) }}</dd></div>
    <div><dt>Delivery</dt><dd>{{ $order->money($order->delivery_fee) }}</dd></div>
    <div class="is-total"><dt>Total</dt><dd>{{ $order->money($order->total_amount) }}</dd></div>
</dl>

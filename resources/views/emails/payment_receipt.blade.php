@extends('emails.layouts.brand')

@section('title', 'Payment Receipt — Order ' . $order->orderNumber())
@section('badge', 'Payment Confirmed')
@section('hero_title', 'Payment Receipt')
@section('hero_subtitle', 'Thank you! Your payment for Order ' . $order->orderNumber() . ' has been confirmed.')

@section('content')
    @php $accent = brand()->emailAccentColor(); @endphp

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;background-color:#E8F7EE;border:1px solid #BBF7D0;border-radius:12px;">
        <tr>
            <td style="padding:16px 20px;text-align:center;">
                <div style="font-size:17px;font-weight:700;color:#15803D;margin-bottom:4px;">Receipt #{{ $order->receiptNumber() }}</div>
                <div style="font-size:13px;color:#166534;">Paid: {{ $order->money($order->total_amount) }} &bull; {{ ($order->payment_completed_at ?? now())->format('F j, Y \a\t g:i A') }}</div>
            </td>
        </tr>
    </table>

    <h2 style="margin:0 0 10px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Payment Details</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:20px;background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:12px;">
        <tr>
            <td style="padding:10px 16px;font-size:13.5px;color:#52525B;">Order / Invoice</td>
            <td align="right" style="padding:10px 16px;font-size:13.5px;font-weight:600;color:#160E4B;">{{ $order->orderNumber() }} &bull; {{ $order->invoiceNumber() }}</td>
        </tr>
        <tr>
            <td style="padding:10px 16px;font-size:13.5px;color:#52525B;">Payment Method</td>
            <td align="right" style="padding:10px 16px;font-size:13.5px;font-weight:600;color:#160E4B;">{{ $order->isDirectPayment() ? 'Direct Bank Transfer' : $order->paymentLabel() }}</td>
        </tr>
        @if ($order->direct_payment_reference || $order->payhere_payment_id || $order->payment_id)
            <tr>
                <td style="padding:10px 16px;font-size:13.5px;color:#52525B;">Reference</td>
                <td align="right" style="padding:10px 16px;font-size:13.5px;font-weight:600;color:#160E4B;">{{ $order->direct_payment_reference ?: ($order->payhere_payment_id ?: $order->payment_id) }}</td>
            </tr>
        @endif
        <tr>
            <td style="padding:10px 16px;border-top:1px solid #EBEBED;font-size:14.5px;font-weight:600;color:#160E4B;">Amount Paid</td>
            <td align="right" style="padding:10px 16px;border-top:1px solid #EBEBED;font-size:15px;font-weight:700;color:{{ $accent }};">{{ $order->money($order->total_amount) }}</td>
        </tr>
    </table>

    <h2 style="margin:0 0 10px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Items Purchased</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;border:1px solid #EBEBED;border-radius:12px;overflow:hidden;">
        @foreach ($orderItems as $item)
            <tr>
                <td style="padding:12px 16px;border-bottom:1px solid #F1F1F3;font-size:13.5px;color:#160E4B;">
                    <strong>{{ $item->product?->name ?? 'Product' }}</strong>
                    <div style="font-size:12px;color:#71717A;">Qty: {{ $item->quantity }} &times; {{ $order->money($item->price) }}</div>
                </td>
                <td align="right" style="padding:12px 16px;border-bottom:1px solid #F1F1F3;font-size:13.5px;font-weight:600;color:#160E4B;">
                    {{ $order->money($item->total) }}
                </td>
            </tr>
        @endforeach
        <tr style="background-color:#FFF5FB;">
            <td style="padding:10px 16px;font-size:14px;font-weight:700;color:#160E4B;">Total Paid (incl. {{ (float) $order->delivery_fee > 0 ? $order->money($order->delivery_fee) . ' delivery' : 'free delivery' }})</td>
            <td align="right" style="padding:10px 16px;font-size:15px;font-weight:700;color:{{ $accent }};">{{ $order->money($order->total_amount) }}</td>
        </tr>
    </table>

    <p style="margin:0;text-align:center;">
        <a href="{{ route('my.orders.receipt', $order->receipt_uuid) }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:10px;">
            View &amp; Print Receipt
        </a>
    </p>
@endsection

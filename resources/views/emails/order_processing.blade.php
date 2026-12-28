@extends('emails.layouts.brand')

@section('title', 'Order Processing — ' . $order->orderNumber())
@section('badge', 'Processing')
@section('hero_title', 'Your Order Is Being Prepared')
@section('hero_subtitle', 'We are carefully preparing your items for dispatch.')

@section('content')
    @php $accent = brand()->emailAccentColor(); @endphp

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:20px;background-color:#FFF5FB;border:1px solid #F6D8EC;border-radius:12px;">
        <tr>
            <td style="padding:16px 20px;text-align:center;">
                <div style="font-size:17px;font-weight:600;color:#160E4B;margin-bottom:4px;">Order {{ $order->orderNumber() }} — Processing</div>
                <div style="font-size:13px;color:{{ $accent }};">Updated on {{ now()->format('F j, Y \a\t g:i A') }}</div>
            </td>
        </tr>
    </table>

    @include('emails.partials.courier_tracking', ['order' => $order])

    <p style="margin:0 0 18px;color:#3F3F46;">
        Hi {{ $customer->first_name ?? $order->customerName() }}, your order <strong>{{ $order->orderNumber() }}</strong> ({{ $order->money($order->total_amount) }}) is currently being prepared by our team. We will notify you as soon as it ships!
    </p>

    <p style="margin:0;text-align:center;">
        <a href="{{ route('my.orders') }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:10px;">
            View Your Order
        </a>
    </p>
@endsection

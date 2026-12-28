@extends('emails.layouts.brand')

@section('title', 'Order Delivered — ' . $order->orderNumber())
@section('badge', 'Delivered')
@section('hero_title', 'Your Order Has Been Delivered')
@section('hero_subtitle', 'Your package arrived safely. We hope you enjoy your purchase!')

@section('content')
    @php
        $accent = brand()->emailAccentColor();
    @endphp

    {{-- Delivered Banner --}}
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;background-color:#E8F7EE;border:1px solid #BBF7D0;border-radius:12px;">
        <tr>
            <td style="padding:18px 20px;text-align:center;">
                <div style="font-size:17px;font-weight:600;color:#15803D;margin-bottom:4px;">Order {{ $order->orderNumber() }} — Delivered</div>
                <div style="font-size:13px;color:#166534;">Delivered on {{ now()->format('F j, Y \a\t g:i A') }}</div>
            </td>
        </tr>
    </table>

    {{-- Delivery Confirmation --}}
    <h2 style="margin:0 0 10px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Delivery Details</h2>
    <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:12px;padding:16px;font-size:13.5px;line-height:1.6;color:#3F3F46;margin-bottom:22px;">
        <div style="font-size:12px;color:#71717A;margin-bottom:2px;">Delivered to</div>
        <strong style="font-size:15px;color:#17171A;">{{ $customer->first_name }} {{ $customer->last_name }}</strong><br>
        {{ $customer->address }}, {{ $customer->city }}
    </div>

    {{-- Summary --}}
    <h2 style="margin:0 0 12px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Order Summary</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;">
        <tr>
            <td width="33%" class="em-stack em-stack-gap" style="padding:0 5px 0 0;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Status</div>
                    <div style="font-size:14px;font-weight:600;color:#15803D;">Delivered</div>
                </div>
            </td>
            <td width="33%" class="em-stack em-stack-gap" style="padding:0 5px;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Payment</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ ucwords(str_replace('_', ' ', $order->payment_status)) }}</div>
                </div>
            </td>
            <td width="34%" class="em-stack" style="padding:0 0 0 5px;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Total</div>
                    <div style="font-size:14px;font-weight:700;color:{{ $accent }};font-variant-numeric:tabular-nums;">{{ $order->money($order->total_amount) }}</div>
                </div>
            </td>
        </tr>
    </table>

    @include('emails.partials.courier_tracking', ['order' => $order])

    @if ($orderItems->isNotEmpty())
        <div style="background-color:#FFF5FB;border:1px solid #F6D8EC;border-radius:12px;padding:16px 18px;margin-bottom:22px;text-align:center;">
            <div style="font-size:15px;font-weight:700;color:#160E4B;margin-bottom:6px;">How did we do? Rate your items ★</div>
            <div style="font-size:13px;color:#52525B;margin-bottom:12px;">Your review helps other shoppers discover their next favorite gift!</div>
            @foreach ($orderItems as $item)
                @if ($item->product)
                    <a href="{{ route('product.show', $item->product_id) }}#reviews" style="display:inline-block;margin:4px;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:12.5px;font-weight:600;padding:8px 14px;border-radius:8px;">
                        ★ Rate {{ \Illuminate\Support\Str::limit($item->product->name, 26) }}
                    </a>
                @endif
            @endforeach
        </div>
    @endif

    <p style="margin:0;text-align:center;">
        <a href="{{ url('/') }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:10px;">
            Continue Shopping
        </a>
    </p>
@endsection

@section('footer_note')
    Thank you for choosing {{ brand()->siteName() }}! Sent to {{ $customer->user->email ?? '' }}.
@endsection

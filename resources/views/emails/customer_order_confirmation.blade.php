@extends('emails.layouts.brand')

@section('title', 'Order Confirmation — ' . $order->orderNumber())
@section('badge', 'Order Confirmed')
@section('hero_title', 'Order Confirmation')
@section('hero_subtitle', "Thank you for your order. We're preparing it for shipment.")

@section('content')
    @php
        $accent = brand()->emailAccentColor();
        $accentSoft = brand()->mixWithWhite($accent, 0.10);
    @endphp

    {{-- Order Number Highlight --}}
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;background-color:{{ $accentSoft }};border:1px solid {{ brand()->rgba($accent, 0.25) }};border-radius:12px;">
        <tr>
            <td style="padding:16px 20px;text-align:center;">
                <div style="font-size:18px;font-weight:600;color:#17171A;letter-spacing:-0.015em;margin-bottom:4px;">Order {{ $order->orderNumber() }}</div>
                <div>Invoice {{ $order->invoiceNumber() }}</div>
                <div style="font-size:13px;color:#52525B;">Placed on {{ $order->created_at->format('F j, Y \a\t g:i A') }}</div>
            </td>
        </tr>
    </table>

    {{-- Order Details 2x2 Grid --}}
    <h2 style="margin:0 0 12px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Order Details</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:24px;">
        <tr>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 6px 10px 0;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Order Status</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ ucfirst($order->order_status ?? 'Pending') }}</div>
                </div>
            </td>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 0 10px 6px;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Payment Status</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ ucwords(str_replace('_', ' ', $order->payment_status ?? 'Pending')) }}</div>
                </div>
            </td>
        </tr>
        <tr>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 6px 0 0;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Payment Method</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ ucwords(str_replace('_', ' ', $order->payment_option)) }}</div>
                </div>
            </td>
            <td width="50%" class="em-stack" style="padding:0 0 0 6px;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Total Amount</div>
                    <div style="font-size:14px;font-weight:600;color:{{ $accent }};font-variant-numeric:tabular-nums;">{{ $order->money($order->total_amount) }}</div>
                </div>
            </td>
        </tr>
    </table>

    @if ($order->isGift())
        <div style="background-color:{{ $accentSoft }};border:1px solid {{ brand()->rgba($accent, 0.25) }};border-radius:12px;padding:14px 16px;font-size:13px;line-height:1.6;color:#3F3F46;margin-bottom:22px;">
            <strong style="color:{{ $accent }};">Gift Order Details</strong>@if ($order->gift_anonymous) &middot; <em>Anonymous Sender</em>@endif<br>
            Sender: {{ $order->giftSenderName() }} ({{ $order->gift_sender_phone }})
            @if ($order->gift_message)
                <br>Gift Note: <em>"{{ $order->gift_message }}"</em>
            @endif
        </div>
    @elseif ($order->isStorePickup())
        <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:12px;padding:12px 16px;font-size:13px;color:#3F3F46;margin-bottom:22px;">
            <strong style="color:#17171A;">Order Type:</strong> Store Pickup
        </div>
    @endif

    {{-- Order Items --}}
    <h2 style="margin:0 0 12px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Order Items</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #EBEBED;border-radius:12px;overflow:hidden;margin-bottom:18px;">
        @foreach ($orderItems as $item)
            <tr>
                <td style="padding:14px 16px;border-bottom:1px solid #F1F1F3;">
                    <div style="font-size:14px;font-weight:600;color:#17171A;margin-bottom:3px;">{{ $item->product->name ?? 'Product' }}</div>
                    <div style="font-size:12.5px;color:#71717A;">Qty: {{ $item->quantity }}</div>
                    @if ($item->variation)
                        @php $vars = json_decode($item->variation, true) ?: []; @endphp
                        @if (count($vars))
                            <div style="margin-top:6px;">
                                @foreach ($vars as $value)
                                    <span style="display:inline-block;padding:2px 8px;margin:0 4px 4px 0;border-radius:6px;background-color:#F4F4F5;color:#52525B;font-size:11.5px;">
                                        {{ $value['variation_name'] ?? '' }}: {{ $value['name'] ?? '' }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </td>
                <td align="right" valign="top" style="padding:14px 16px;border-bottom:1px solid #F1F1F3;font-size:14px;font-weight:600;color:#17171A;white-space:nowrap;font-variant-numeric:tabular-nums;">
                    {{ $order->money($item->total) }}
                </td>
            </tr>
        @endforeach

        {{-- Totals --}}
        <tr style="background-color:#FAFAFA;">
            <td style="padding:10px 16px 4px;font-size:13px;color:#52525B;">Subtotal</td>
            <td align="right" style="padding:10px 16px 4px;font-size:13px;color:#17171A;font-variant-numeric:tabular-nums;">{{ $order->money($order->sub_total_amount ?? 0) }}</td>
        </tr>
        <tr style="background-color:#FAFAFA;">
            <td style="padding:4px 16px;font-size:13px;color:#52525B;">Delivery Fee</td>
            <td align="right" style="padding:4px 16px;font-size:13px;color:#17171A;font-variant-numeric:tabular-nums;">{{ $order->money($order->delivery_fee ?? 0) }}</td>
        </tr>
        <tr style="background-color:#FAFAFA;">
            <td style="padding:4px 16px 12px;font-size:13px;color:#52525B;">Delivery Option</td>
            <td align="right" style="padding:4px 16px 12px;font-size:13px;color:#17171A;">{{ $order->delivery_option_name ?: 'Not specified' }}</td>
        </tr>
        <tr style="background-color:#FAFAFA;">
            <td style="padding:12px 16px;border-top:1px solid #EBEBED;font-size:15px;font-weight:600;color:#17171A;">Total</td>
            <td align="right" style="padding:12px 16px;border-top:1px solid #EBEBED;font-size:15px;font-weight:700;color:{{ $accent }};font-variant-numeric:tabular-nums;">{{ $order->money($order->total_amount) }}</td>
        </tr>
    </table>

    {{-- Shipping Address --}}
    <h2 style="margin:0 0 10px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Shipping Address</h2>
    <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:12px;padding:14px 16px;font-size:13.5px;line-height:1.6;color:#3F3F46;margin-bottom:20px;">
        <strong style="color:#17171A;">{{ $customer->first_name }} {{ $customer->last_name }}</strong><br>
        {{ $customer->address }}<br>
        {{ $customer->city }}, {{ $customer->state }} {{ $customer->zip }}<br>
        {{ $customer->country }}<br>
        Phone: {{ $customer->phone }}
    </div>

    {{-- What's Next --}}
    <div style="background-color:#FAFAFA;border-left:3px solid {{ $accent }};border-radius:0 10px 10px 0;padding:14px 16px;font-size:13px;color:#52525B;">
        <strong style="display:block;color:#17171A;margin-bottom:4px;">What's Next?</strong>
        We'll send you a shipping confirmation email once your order ships. Please allow 1–2 business days for processing.
    </div>
@endsection

@section('footer_note')
    This confirmation was sent to {{ $customer->user->email ?? '' }}. Please do not reply to this automated email.
@endsection

@extends('emails.layouts.brand')

@section('title', 'New Order Notification — ' . $order->orderNumber())
@section('badge', 'New Order')
@section('hero_title', 'New Order Received')
@section('hero_subtitle', 'Order ' . $order->orderNumber() . ' is awaiting processing in the admin panel.')

@section('content')
    @php
        $accent = brand()->emailAccentColor();
        $accentSoft = brand()->mixWithWhite($accent, 0.10);
    @endphp

    {{-- Action Banner --}}
    <div style="background-color:{{ $accentSoft }};border:1px solid {{ brand()->rgba($accent, 0.25) }};border-radius:10px;padding:12px 16px;margin-bottom:22px;font-size:13.5px;font-weight:500;color:#17171A;">
        Action Required: New order received on {{ $order->created_at->format('F j, Y \a\t g:i A') }}
    </div>

    {{-- Order Summary Grid --}}
    <h2 style="margin:0 0 12px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Order Summary</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;">
        <tr>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 6px 10px 0;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Order Number</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ $order->orderNumber() }}</div>
                </div>
            </td>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 0 10px 6px;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Order Value</div>
                    <div style="font-size:14px;font-weight:700;color:{{ $accent }};font-variant-numeric:tabular-nums;">{{ $order->money($order->total_amount) }}</div>
                </div>
            </td>
        </tr>
        <tr>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 6px 10px 0;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Items / Quantity</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ $orderItems->count() }} items ({{ $orderItems->sum('quantity') }} qty)</div>
                </div>
            </td>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 0 10px 6px;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Payment Method</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ ucwords(str_replace('_', ' ', $order->payment_option)) }}</div>
                </div>
            </td>
        </tr>
        <tr>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 6px 0 0;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Delivery Option</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ $order->delivery_option_name ?? 'Standard Delivery' }}</div>
                </div>
            </td>
            <td width="50%" class="em-stack" style="padding:0 0 0 6px;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Delivery Fee</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;font-variant-numeric:tabular-nums;">{{ $order->money($order->delivery_fee ?? 0) }}</div>
                </div>
            </td>
        </tr>
    </table>

    {{-- Customer / Recipient Details --}}
    <h2 style="margin:0 0 10px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">
        {{ $order->isGift() ? 'Recipient Information (Gift Order)' : 'Customer Information' }}
    </h2>
    <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:12px;padding:14px 16px;font-size:13.5px;line-height:1.65;color:#3F3F46;margin-bottom:22px;">
        <strong style="color:#17171A;">{{ $customer->first_name }} {{ $customer->last_name }}</strong>
        <span style="display:inline-block;margin-left:6px;padding:1px 8px;border-radius:999px;background-color:{{ $accentSoft }};color:{{ $accent }};font-size:11px;font-weight:600;">{{ $order->orderTypeLabel() }}</span><br>
        Email: {{ $customer->user->email ?? 'N/A' }}<br>
        Phone: {{ $customer->phone }}<br>
        Address: {{ $customer->address }}, {{ $customer->city }}, {{ $customer->state }} {{ $customer->zip }}, {{ $customer->country }}
    </div>

    @if ($order->isGift())
        <h2 style="margin:0 0 10px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:{{ $accent }};">Gift Sender Information</h2>
        <div style="background-color:{{ $accentSoft }};border:1px solid {{ brand()->rgba($accent, 0.25) }};border-radius:12px;padding:14px 16px;font-size:13.5px;line-height:1.65;color:#3F3F46;margin-bottom:22px;">
            <strong style="color:#17171A;">{{ $order->giftSenderName() }}</strong>
            @if ($order->gift_anonymous)
                <span style="display:inline-block;margin-left:6px;padding:1px 8px;border-radius:999px;background-color:#FEF3C7;color:#92400E;font-size:11px;font-weight:700;">Keep Sender Anonymous</span>
            @endif
            <br>
            Phone: {{ $order->gift_sender_phone ?? 'N/A' }}<br>
            Email: {{ $order->gift_sender_email ?? 'N/A' }}
            @if ($order->gift_message)
                <br>Gift Note: <em>"{{ $order->gift_message }}"</em>
            @endif
        </div>
    @endif

    {{-- Order Items --}}
    <h2 style="margin:0 0 10px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Order Items</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #EBEBED;border-radius:12px;overflow:hidden;margin-bottom:24px;">
        <tr style="background-color:#FAFAFA;">
            <th align="left" style="padding:10px 14px;font-size:11.5px;font-weight:600;color:#71717A;text-transform:uppercase;border-bottom:1px solid #EBEBED;">Product</th>
            <th align="center" style="padding:10px 10px;font-size:11.5px;font-weight:600;color:#71717A;text-transform:uppercase;border-bottom:1px solid #EBEBED;">Qty</th>
            <th align="right" style="padding:10px 14px;font-size:11.5px;font-weight:600;color:#71717A;text-transform:uppercase;border-bottom:1px solid #EBEBED;">Total</th>
        </tr>
        @foreach ($orderItems as $item)
            <tr>
                <td style="padding:12px 14px;border-bottom:1px solid #F1F1F3;font-size:13.5px;color:#17171A;">
                    <div style="font-weight:600;">{{ $item->product->name ?? 'Product' }}</div>
                    <div style="font-size:12px;color:#71717A;">Unit: {{ $order->money($item->price) }}</div>
                    @if ($item->variation)
                        @php $vars = json_decode($item->variation, true) ?: []; @endphp
                        @if (count($vars))
                            <div style="margin-top:4px;">
                                @foreach ($vars as $value)
                                    <span style="display:inline-block;padding:2px 7px;margin:0 4px 2px 0;border-radius:6px;background-color:#F4F4F5;color:#52525B;font-size:11px;">
                                        {{ $value['variation_name'] ?? '' }}: {{ $value['name'] ?? '' }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </td>
                <td align="center" style="padding:12px 10px;border-bottom:1px solid #F1F1F3;font-size:13.5px;color:#17171A;">{{ $item->quantity }}</td>
                <td align="right" style="padding:12px 14px;border-bottom:1px solid #F1F1F3;font-size:13.5px;font-weight:600;color:#17171A;white-space:nowrap;font-variant-numeric:tabular-nums;">{{ $order->money($item->total) }}</td>
            </tr>
        @endforeach
        <tr style="background-color:#FAFAFA;">
            <td colspan="2" style="padding:12px 14px;font-size:14px;font-weight:600;color:#17171A;">Total Order Value</td>
            <td align="right" style="padding:12px 14px;font-size:15px;font-weight:700;color:{{ $accent }};white-space:nowrap;font-variant-numeric:tabular-nums;">{{ $order->money($order->total_amount) }}</td>
        </tr>
    </table>

    {{-- CTA to Admin Order --}}
    <p style="margin:0;text-align:center;">
        <a href="{{ route('orders.show', $order->order_uuid) }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:10px;">
            Manage Order {{ $order->orderNumber() }}
        </a>
    </p>
@endsection

@section('footer_note')
    Automated order alert sent to store administrators and vendors · Generated {{ now()->format('F j, Y \a\t g:i A') }}
@endsection

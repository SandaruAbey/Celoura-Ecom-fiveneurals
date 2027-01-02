@extends('emails.layouts.brand')

@section('title', ($order->isStorePickup() ? 'Your Order Is Ready for Pickup — ' : 'Your Order Has Shipped — ') . $order->orderNumber())
@section('badge', $order->isStorePickup() ? 'Ready for Pickup' : 'Shipped')
@section('hero_title', $order->isStorePickup() ? 'Your Order Is Ready for Pickup!' : 'Your Order Has Shipped')
@section('hero_subtitle', $order->isStorePickup() ? 'Good news — your order is packed and ready for collection at our store.' : 'Good news — your package is on its way to you.')

@section('content')
    @php
        $accent = brand()->emailAccentColor();
        $accentSoft = brand()->mixWithWhite($accent, 0.10);
        $isPickup = $order->isStorePickup();
    @endphp

    {{-- Status Highlight --}}
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:20px;background-color:#EFF6FF;border:1px solid #BFDBFE;border-radius:12px;">
        <tr>
            <td style="padding:16px 20px;text-align:center;">
                <div style="font-size:17px;font-weight:600;color:#1D4ED8;margin-bottom:4px;">Order {{ $order->orderNumber() }} — {{ $isPickup ? 'Ready for Pickup' : 'Shipped' }}</div>
                <div style="font-size:13px;color:#3B82F6;">Updated on {{ now()->format('F j, Y \a\t g:i A') }}</div>
            </td>
        </tr>
    </table>

    @if ($isPickup)
        <div style="background-color:{{ $accentSoft }};border:1px solid {{ brand()->rgba($accent, 0.25) }};border-radius:10px;padding:16px;text-align:center;margin-bottom:22px;">
            <div style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;margin-bottom:4px;">Pickup Location</div>
            <div style="font-size:15px;font-weight:700;color:#17171A;">{{ $order->pickup_store_name ?: brand()->siteName() }}</div>
            @if ($order->pickup_store_address)
                <div style="font-size:13px;color:#52525B;margin-top:4px;">{{ $order->pickup_store_address }}</div>
            @endif
            @if ($order->pickupMapUrl())
                <div style="margin-top:10px;">
                    <a href="{{ $order->pickupMapUrl() }}" style="display:inline-block;padding:8px 16px;border-radius:8px;background-color:{{ $accent }};color:#FFFFFF;font-size:12.5px;font-weight:600;text-decoration:none;">Open Store Location in Maps</a>
                </div>
            @endif
        </div>
    @else
        {{-- Estimated Delivery --}}
        <div style="background-color:{{ $accentSoft }};border:1px solid {{ brand()->rgba($accent, 0.25) }};border-radius:10px;padding:14px 16px;text-align:center;margin-bottom:22px;">
            <div style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;margin-bottom:4px;">Estimated Delivery Window</div>
            <div style="font-size:15px;font-weight:600;color:#17171A;">{{ now()->addDays(3)->format('F j, Y') }} – {{ now()->addDays(5)->format('F j, Y') }}</div>
        </div>

        @include('emails.partials.courier_tracking', ['order' => $order])
    @endif

    {{-- Order Summary --}}
    <h2 style="margin:0 0 12px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Order Summary</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;">
        <tr>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 6px 10px 0;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Order Status</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ $isPickup ? 'Ready for Pickup' : 'Shipped' }}</div>
                </div>
            </td>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 0 10px 6px;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Payment Status</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ ucwords(str_replace('_', ' ', $order->payment_status)) }}</div>
                </div>
            </td>
        </tr>
        <tr>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 6px 0 0;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Shipping Method</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ $order->delivery_option_name ?: 'Standard Shipping' }}</div>
                </div>
            </td>
            <td width="50%" class="em-stack" style="padding:0 0 0 6px;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Total Amount</div>
                    <div style="font-size:14px;font-weight:700;color:{{ $accent }};font-variant-numeric:tabular-nums;">{{ $order->money($order->total_amount) }}</div>
                </div>
            </td>
        </tr>
    </table>

    {{-- Shipping Address --}}
    <h2 style="margin:0 0 10px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Shipping Address</h2>
    <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:12px;padding:14px 16px;font-size:13.5px;line-height:1.6;color:#3F3F46;">
        <strong style="color:#17171A;">{{ $customer->first_name }} {{ $customer->last_name }}</strong><br>
        {{ $customer->address }}<br>
        {{ $customer->city }}, {{ $customer->state }} {{ $customer->zip }}<br>
        {{ $customer->country }}<br>
        Phone: {{ $customer->phone }}
    </div>
@endsection

@section('footer_note')
    We'll send you another update once your package is delivered. Sent to {{ $customer->user->email ?? '' }}.
@endsection

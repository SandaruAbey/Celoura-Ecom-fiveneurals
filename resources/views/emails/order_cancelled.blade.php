@extends('emails.layouts.brand')

@section('title', 'Order Cancelled — ' . $order->orderNumber())
@section('badge', 'Cancelled')
@section('hero_title', 'Order Cancelled')
@section('hero_subtitle', 'Order ' . $order->orderNumber() . ' has been cancelled.')

@section('content')
    @php
        $accent = brand()->emailAccentColor();
    @endphp

    {{-- Cancelled Status Banner --}}
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:20px;background-color:#FEF2F2;border:1px solid #FECACA;border-radius:12px;">
        <tr>
            <td style="padding:16px 20px;text-align:center;">
                <div style="font-size:17px;font-weight:600;color:#DC2626;margin-bottom:4px;">Order {{ $order->orderNumber() }} — Cancelled</div>
                <div style="font-size:13px;color:#991B1B;">Cancelled on {{ now()->format('F j, Y \a\t g:i A') }}</div>
            </td>
        </tr>
    </table>

    @if (! empty($cancellation_reason))
        <div style="background-color:#FFF7ED;border:1px solid #FED7AA;border-radius:10px;padding:14px 16px;margin-bottom:20px;font-size:13.5px;color:#9A3412;">
            <strong style="display:block;margin-bottom:4px;">Reason</strong>
            {{ $cancellation_reason }}
        </div>
    @endif

    @if ($order->payment_status !== 'pending')
        <div style="background-color:#E8F7EE;border:1px solid #BBF7D0;border-radius:12px;padding:16px 20px;text-align:center;margin-bottom:22px;">
            <div style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#166534;margin-bottom:4px;">Refund Information</div>
            <div style="font-size:20px;font-weight:700;color:#15803D;margin-bottom:4px;font-variant-numeric:tabular-nums;">{{ $order->money($order->total_amount) }}</div>
            <div style="font-size:13px;color:#166534;">A full refund will be credited to your original payment method within 3–5 business days.</div>
        </div>
    @endif

    {{-- Cancelled Summary Grid --}}
    <h2 style="margin:0 0 12px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Cancelled Order Summary</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:22px;">
        <tr>
            <td width="50%" class="em-stack em-stack-gap" style="padding:0 6px 10px 0;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Order Status</div>
                    <div style="font-size:14px;font-weight:600;color:#DC2626;">Cancelled</div>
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
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Original Order Date</div>
                    <div style="font-size:14px;font-weight:600;color:#17171A;">{{ $order->created_at->format('F j, Y') }}</div>
                </div>
            </td>
            <td width="50%" class="em-stack" style="padding:0 0 0 6px;">
                <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;">
                    <div style="font-size:11.5px;color:#71717A;margin-bottom:3px;">Total Amount</div>
                    <div style="font-size:14px;font-weight:700;color:#17171A;font-variant-numeric:tabular-nums;">{{ $order->money($order->total_amount) }}</div>
                </div>
            </td>
        </tr>
    </table>

    {{-- Cancelled Items --}}
    <h2 style="margin:0 0 10px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Cancelled Items</h2>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #EBEBED;border-radius:12px;overflow:hidden;margin-bottom:22px;">
        @foreach ($orderItems as $item)
            <tr>
                <td style="padding:12px 16px;border-bottom:1px solid #F1F1F3;">
                    <div style="font-size:14px;font-weight:600;color:#17171A;margin-bottom:2px;">{{ $item->product->name ?? 'Product' }}</div>
                    <div style="font-size:12.5px;color:#71717A;">Quantity: {{ $item->quantity }}</div>
                    @if ($item->variation)
                        @php $vars = json_decode($item->variation, true) ?: []; @endphp
                        @if (count($vars))
                            <div style="margin-top:5px;">
                                @foreach ($vars as $value)
                                    <span style="display:inline-block;padding:2px 8px;margin:0 4px 2px 0;border-radius:6px;background-color:#F4F4F5;color:#52525B;font-size:11px;">
                                        {{ $value['variation_name'] ?? '' }}: {{ $value['name'] ?? '' }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </td>
                <td align="right" valign="top" style="padding:12px 16px;border-bottom:1px solid #F1F1F3;font-size:14px;font-weight:600;color:#52525B;white-space:nowrap;font-variant-numeric:tabular-nums;">
                    {{ $order->money($item->total) }}
                </td>
            </tr>
        @endforeach
    </table>

    <p style="margin:0;text-align:center;">
        <a href="{{ url('/') }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:10px;">
            Return to Store
        </a>
    </p>
@endsection

@section('footer_note')
    Need help with this cancellation? Reach out to our support team anytime. Sent to {{ $customer->user->email ?? '' }}.
@endsection

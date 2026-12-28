@extends('emails.layouts.brand')

@section('title', 'You Left Items in Your Cart')
@section('badge', 'Cart Reminder')
@section('hero_title', 'Your Cart Is Waiting')
@section('hero_subtitle', 'Complete your checkout before your favorite items sell out.')

@section('content')
    @php $accent = brand()->emailAccentColor(); @endphp

    <p style="margin:0 0 10px;font-size:15px;font-weight:600;color:#17171A;">Hello {{ $user->name }},</p>
    <p style="margin:0 0 20px;color:#3F3F46;">
        You have items waiting in your cart. Here is a quick summary of what you picked:
    </p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #EBEBED;border-radius:12px;overflow:hidden;margin-bottom:24px;">
        <tr style="background-color:#FAFAFA;">
            <th align="left" style="padding:10px 14px;font-size:11.5px;font-weight:600;color:#71717A;text-transform:uppercase;border-bottom:1px solid #EBEBED;">Product</th>
            <th align="center" style="padding:10px 10px;font-size:11.5px;font-weight:600;color:#71717A;text-transform:uppercase;border-bottom:1px solid #EBEBED;">Qty</th>
            <th align="right" style="padding:10px 10px;font-size:11.5px;font-weight:600;color:#71717A;text-transform:uppercase;border-bottom:1px solid #EBEBED;">Price</th>
            <th align="right" style="padding:10px 14px;font-size:11.5px;font-weight:600;color:#71717A;text-transform:uppercase;border-bottom:1px solid #EBEBED;">Total</th>
        </tr>
        @foreach ($cartItems as $item)
            <tr>
                <td style="padding:12px 14px;border-bottom:1px solid #F1F1F3;font-size:13.5px;font-weight:600;color:#17171A;">
                    {{ $item->product->name ?? 'N/A' }}
                </td>
                <td align="center" style="padding:12px 10px;border-bottom:1px solid #F1F1F3;font-size:13.5px;color:#52525B;">
                    {{ $item->quantity }}
                </td>
                <td align="right" style="padding:12px 10px;border-bottom:1px solid #F1F1F3;font-size:13.5px;color:#52525B;white-space:nowrap;font-variant-numeric:tabular-nums;">
                    {{ money()->format($item->price) }}
                </td>
                <td align="right" style="padding:12px 14px;border-bottom:1px solid #F1F1F3;font-size:13.5px;font-weight:600;color:#17171A;white-space:nowrap;font-variant-numeric:tabular-nums;">
                    {{ money()->format($item->total) }}
                </td>
            </tr>
        @endforeach
        <tr style="background-color:#FAFAFA;">
            <td colspan="3" align="right" style="padding:12px 10px;font-size:14px;font-weight:600;color:#17171A;">Total</td>
            <td align="right" style="padding:12px 14px;font-size:15px;font-weight:700;color:{{ $accent }};white-space:nowrap;font-variant-numeric:tabular-nums;">
                {{ money()->format($cartItems->sum('total')) }}
            </td>
        </tr>
    </table>

    <p style="margin:0;text-align:center;">
        <a href="{{ url('/cart') }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:10px;">
            Complete Your Purchase
        </a>
    </p>
@endsection

@if ($order->hasTracking())
    @php $accent = brand()->emailAccentColor(); @endphp
    <h2 style="margin:0 0 10px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:#71717A;">Courier &amp; Tracking Details</h2>
    <div style="background-color:#FFF5FB;border:1px solid #F6D8EC;border-radius:12px;padding:16px 18px;font-size:13.5px;line-height:1.65;color:#160E4B;margin-bottom:22px;">
        @if ($order->courier_name)
            <div><strong>Courier Service:</strong> {{ $order->courier_name }}</div>
        @endif
        @if ($order->tracking_number)
            <div><strong>Tracking Number:</strong> <span style="font-family:monospace;font-weight:700;color:{{ $accent }};">{{ $order->tracking_number }}</span></div>
        @endif
        @if ($order->courier_notes)
            <div style="margin-top:4px;color:#52525B;">{{ $order->courier_notes }}</div>
        @endif
        @if ($order->courier_tracking_url)
            <div style="margin-top:12px;">
                <a href="{{ $order->courier_tracking_url }}" target="_blank" rel="noopener" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:13px;font-weight:600;padding:8px 18px;border-radius:8px;">
                    Track Your Shipment &rarr;
                </a>
            </div>
        @endif
    </div>
@endif

@php
    $isDelivered = $order->statusKey() === 'delivered';
@endphp

<ul class="sf-order-lines">
    @foreach ($order->orderItems as $item)
        <li class="d-flex align-items-center gap-3 flex-wrap">
            <img src="{{ $item->product?->image ? asset('storage/products/' . $item->product->image) : asset('assets/img/no-product.png') }}" alt="" width="64" height="64" style="background: #FEEDF7; padding: 6px; border-radius: 10px; object-fit: contain;">
            <div class="sf-order-line-name flex-grow-1">
                @if ($item->product)
                    <a href="{{ route('product.show', $item->product_id) }}">{{ $item->product->name }}</a>
                @else
                    <span>Product no longer available</span>
                @endif
                @if ($item->variation)
                    <ul class="sf-cart-options">
                        @foreach (json_decode($item->variation, true) ?: [] as $option)
                            <li>{{ $option['variation_name'] }}: <span>{{ $option['name'] }}</span></li>
                        @endforeach
                    </ul>
                @endif
                <small>{{ $order->money($item->price) }} x {{ $item->quantity }}</small>
            </div>
            <div class="d-flex align-items-center gap-2 ms-auto">
                <strong>{{ $order->money($item->total) }}</strong>
                @if ($isDelivered && $item->product)
                    <a href="{{ route('product.show', $item->product_id) }}#reviews"
                        class="badge text-decoration-none py-2 px-3 no-print"
                        style="background: #F82BA9; color: #FFFFFF; font-weight: 600; border-radius: 999px;">
                        <i class="fa-solid fa-star me-1"></i>Rate Product
                    </a>
                @endif
            </div>
        </li>
    @endforeach
</ul>

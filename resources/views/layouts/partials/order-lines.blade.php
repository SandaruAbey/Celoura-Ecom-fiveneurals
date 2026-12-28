<ul class="sf-order-lines">
    @foreach ($order->orderItems as $item)
        <li>
            <img src="{{ $item->product?->image ? asset('storage/products/' . $item->product->image) : asset('assets/img/no-product.png') }}" alt="" width="64" height="64">
            <div class="sf-order-line-name">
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
            <strong>{{ $order->money($item->total) }}</strong>
        </li>
    @endforeach
</ul>

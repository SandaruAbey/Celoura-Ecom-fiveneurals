@if ($miniCartItems->isEmpty())
    <p class="text-muted text-center mb-0 py-2 font-sm">Your cart is empty.</p>
@else
    <ul>
        @foreach ($miniCartItems->take(3) as $miniItem)
            <li>
                <div class="shopping-cart-img">
                    <a href="{{ route('product.show', $miniItem->product_id) }}">
                        <img src="{{ $miniItem->product?->image ? asset('storage/products/' . $miniItem->product->image) : asset('assets/img/no-product.png') }}"
                            alt="{{ $miniItem->product?->name }}" loading="lazy" />
                    </a>
                </div>
                <div class="shopping-cart-title">
                    <h4><a href="{{ route('product.show', $miniItem->product_id) }}">{{ Str::limit($miniItem->product?->name, 28) }}</a></h4>
                    <h4><span>{{ $miniItem->quantity }} &times; </span>{{ money()->show($miniItem->price) }}</h4>
                </div>
                <div class="shopping-cart-delete">
                    <form method="POST" action="{{ route('cart.remove', $miniItem->id) }}" data-cart-action>
                        @csrf
                        <button type="submit" aria-label="Remove {{ $miniItem->product?->name }} from cart">
                            <i class="fi-rs-cross-small"></i>
                        </button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
    <div class="shopping-cart-footer">
        <div class="shopping-cart-total">
            <h4>Total <span>{{ money()->format(money()->cartTotal($miniCartItems)) }}</span></h4>
        </div>
        <div class="shopping-cart-button">
            <a href="{{ route('cart') }}" class="outline">View cart</a>
            <a href="{{ route('cart.checkout') }}">Checkout</a>
        </div>
    </div>
@endif

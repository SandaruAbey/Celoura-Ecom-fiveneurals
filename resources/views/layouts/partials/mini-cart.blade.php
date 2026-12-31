@php
    $miniCartCount = $miniCartItems->count();
    $miniCartTotal = money()->cartTotal($miniCartItems);
@endphp
<div class="dropdown-cart-header">
    <span>{{ $miniCartCount }} {{ \Illuminate\Support\Str::plural('Item', $miniCartCount) }}</span>
    <a href="{{ route('cart') }}">View Cart</a>
</div>
@if ($miniCartItems->isEmpty())
    <div class="p-3 text-center text-muted small">Your shopping bag is empty.</div>
@else
    <ul class="dropdown-cart-list">
        @foreach ($miniCartItems->take(4) as $cItem)
            @if ($cItem->product)
                @php
                    $thumbUrl = $cItem->variant?->imageUrl()
                        ?: ($cItem->product->image ? asset('storage/products/' . $cItem->product->image) : asset('assets/img/no-product.png'));
                @endphp
                <li>
                    <div class="dropdown-cart-item">
                        <div class="cart-img">
                            <a href="{{ route('product.show', $cItem->product->id) }}">
                                <img src="{{ $thumbUrl }}" alt="{{ $cItem->product->name }}" loading="lazy">
                            </a>
                        </div>
                        <div class="cart-info">
                            <h4><a href="{{ route('product.show', $cItem->product->id) }}">{{ \Illuminate\Support\Str::limit($cItem->product->name, 26) }}</a></h4>
                            <p class="cart-qty">{{ $cItem->quantity }}x - <span class="cart-amount">{{ money()->show($cItem->price ?? $cItem->product->sellingPrice()) }}</span></p>
                        </div>
                        <form method="POST" action="{{ route('cart.remove', $cItem->id) }}" data-cart-action class="ms-auto">
                            @csrf
                            <button type="submit" class="cart-remove border-0 bg-transparent text-muted p-1" title="Remove item" aria-label="Remove {{ $cItem->product->name }} from cart">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </form>
                    </div>
                </li>
            @endif
        @endforeach
    </ul>
    <div class="dropdown-cart-bottom">
        <div class="dropdown-cart-total">
            <span>Total</span>
            <span class="total-amount">{{ money()->format($miniCartTotal) }}</span>
        </div>
        <a href="{{ route('cart.checkout') }}" class="theme-btn w-100 justify-content-center">Checkout</a>
    </div>
@endif

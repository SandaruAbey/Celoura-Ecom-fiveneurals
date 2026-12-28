@props(['product', 'config'])

@php
    $productUrl = route('product.show', $product->id);
    $image = $product->image ? asset('storage/products/' . $product->image) : asset('assets/img/no-product.png');
@endphp

<article class="product-cart-wrap style-2" data-deal-ends="{{ $product->deal_ends_at->toIso8601String() }}">
    <div class="product-img-action-wrap">
        <div class="product-img">
            <a href="{{ $productUrl }}">
                <img src="{{ $image }}" alt="{{ $product->name }}" loading="lazy" />
            </a>
        </div>
    </div>
    <div class="product-content-wrap">
        <div class="deals-countdown-wrap">
            <div class="sf-countdown" role="timer" aria-label="Time left on this deal">
                <div class="sf-countdown-box"><span class="sf-countdown-num" data-unit="days">00</span><span class="sf-countdown-label">Days</span></div>
                <div class="sf-countdown-box"><span class="sf-countdown-num" data-unit="hours">00</span><span class="sf-countdown-label">Hours</span></div>
                <div class="sf-countdown-box"><span class="sf-countdown-num" data-unit="mins">00</span><span class="sf-countdown-label">Mins</span></div>
                <div class="sf-countdown-box"><span class="sf-countdown-num" data-unit="secs">00</span><span class="sf-countdown-label">Sec</span></div>
            </div>
        </div>
        <div class="deals-content">
            <h2><a href="{{ $productUrl }}">{{ $product->name }}</a></h2>
            <x-rating :value="$product->reviews_avg_rating" />
            <div>
                <span class="font-small text-muted">By <a href="{{ route('search') }}">{{ brand()->siteName() }}</a></span>
            </div>
            <div class="product-card-bottom">
                <x-price :product="$product" :config="$config" />
                <div class="add-cart">
                    @if ($product->is_stock_available)
                        <x-add-button :product="$product" class="add"><i class="fi-rs-shopping-cart mr-5"></i>Add</x-add-button>
                    @else
                        <span class="add is-disabled">Sold out</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</article>

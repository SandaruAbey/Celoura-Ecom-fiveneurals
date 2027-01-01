@props(['product', 'config'])

@php
    $productUrl = route('product.show', $product->id);
    $image = $product->image ? asset('storage/products/' . $product->image) : asset('assets/img/no-product.png');
    $hasDiscount = $product->discount_price && $product->price > $product->discount_price;
    $discountPercent = $hasDiscount ? round((($product->price - $product->discount_price) / $product->price) * 100) : 0;
    $rating = round((float) ($product->reviews_avg_rating ?? 0));
@endphp

<article class="product-item celoura-deal-card" data-deal-ends="{{ $product->deal_ends_at->toIso8601String() }}">
    <div class="product-img">
        @if ($hasDiscount)
            <span class="type hot">-{{ $discountPercent }}% Deal</span>
        @else
            <span class="type hot">Limited Deal</span>
        @endif
        <a href="{{ $productUrl }}">
            <img src="{{ $image }}" alt="{{ $product->name }}" loading="lazy" />
        </a>

        <div class="celoura-deal-timer-wrap">
            <div class="sf-countdown" role="timer" aria-label="Time left on this deal">
                <div class="sf-countdown-box"><span class="sf-countdown-num" data-unit="days">00</span><span class="sf-countdown-label">Days</span></div>
                <div class="sf-countdown-box"><span class="sf-countdown-num" data-unit="hours">00</span><span class="sf-countdown-label">Hrs</span></div>
                <div class="sf-countdown-box"><span class="sf-countdown-num" data-unit="mins">00</span><span class="sf-countdown-label">Min</span></div>
                <div class="sf-countdown-box"><span class="sf-countdown-num" data-unit="secs">00</span><span class="sf-countdown-label">Sec</span></div>
            </div>
        </div>
    </div>

    <div class="product-content">
        <div class="product-info">
            @if ($product->category)
                <a href="{{ route('category.filter', $product->category->slug) }}" class="product-cat-label">{{ $product->category->name }}</a>
            @endif
            <h3 class="product-title"><a href="{{ $productUrl }}" title="{{ $product->name }}">{{ $product->name }}</a></h3>
            <div class="product-rate" aria-label="Rated {{ $rating }} out of 5">
                @for ($i = 1; $i <= 5; $i++)
                    <i class="{{ $i <= $rating ? 'fa-solid' : 'fa-regular' }} fa-star"></i>
                @endfor
            </div>
            <x-price :product="$product" :config="$config" />
        </div>
        @if ($product->is_stock_available)
            <x-add-button :product="$product" class="product-cart-btn" title="Add to Cart">
                <i class="fa-solid fa-bag-shopping"></i>
            </x-add-button>
        @else
            <span class="product-cart-btn is-disabled" title="Out of stock">
                <i class="fa-solid fa-ban"></i>
            </span>
        @endif
    </div>
</article>

@props(['product', 'config', 'variant' => 'default'])

@php
    $hasDiscount = $product->discount_price && $product->price > $product->discount_price;
    $discountPercent = $hasDiscount ? round((($product->price - $product->discount_price) / $product->price) * 100) : 0;
    $isNew = $product->created_at && $product->created_at->gt(now()->subDays(14));
    $mainImage = $product->image ? asset('storage/products/' . $product->image) : asset('assets/img/no-product.png');
    $productUrl = route('product.show', $product->id);
    $rating = round((float) ($product->reviews_avg_rating ?? 0));
@endphp

<article {{ $attributes->class(['product-item']) }}>
    <div class="product-img">
        @if (! $product->is_stock_available)
            <span class="type oos">Out Of Stock</span>
        @elseif ($hasDiscount)
            <span class="type discount">{{ $discountPercent }}% Off</span>
        @elseif ($isNew)
            <span class="type new">New</span>
        @endif

        <a href="{{ $productUrl }}" class="d-block w-100 h-100">
            <img src="{{ $mainImage }}" alt="{{ $product->name }}" loading="lazy" />
        </a>

        <div class="product-action-wrap">
            <div class="product-action">
                <a href="{{ $productUrl }}" title="View Details" aria-label="View {{ $product->name }}">
                    <i class="fa-regular fa-eye"></i>
                </a>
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
            <x-add-button :product="$product" class="product-cart-btn" title="Add to Cart" aria-label="Add {{ $product->name }} to cart">
                <i class="fa-solid fa-bag-shopping"></i>
            </x-add-button>
        @else
            <span class="product-cart-btn is-disabled" title="Out of stock" aria-label="Out of stock">
                <i class="fa-solid fa-ban"></i>
            </span>
        @endif
    </div>
</article>

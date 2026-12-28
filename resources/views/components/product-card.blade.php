@props(['product', 'config', 'variant' => 'default'])

@php
    $hasDiscount = $product->discount_price && $product->price > $product->discount_price;
    $discountPercent = $hasDiscount ? round((($product->price - $product->discount_price) / $product->price) * 100) : 0;
    $isNew = $product->created_at && $product->created_at->gt(now()->subDays(14));
    $mainImage = $product->image ? asset('storage/products/' . $product->image) : asset('assets/img/no-product.png');
    $hoverImagePath = $product->relationLoaded('images') ? $product->images->first()?->image_path : null;
    $productUrl = route('product.show', $product->id);
    $isCompact = $variant === 'compact';
@endphp

<article {{ $attributes->class(['product-cart-wrap']) }}>
    <div class="product-img-action-wrap">
        <div class="product-img product-img-zoom">
            <a href="{{ $productUrl }}">
                <img class="default-img" src="{{ $mainImage }}" alt="{{ $product->name }}" loading="lazy" />
                @if ($hoverImagePath)
                    <img class="hover-img" src="{{ asset('storage/products/sub-images/' . $hoverImagePath) }}" alt="" loading="lazy" />
                @endif
            </a>
        </div>
        <div class="product-action-1">
            <a aria-label="View product" class="action-btn" href="{{ $productUrl }}"><i class="fi-rs-eye"></i></a>
        </div>
        @if (! $product->is_stock_available)
            <div class="product-badges product-badges-position product-badges-mrg">
                <span class="hot">Sold out</span>
            </div>
        @elseif ($hasDiscount)
            <div class="product-badges product-badges-position product-badges-mrg">
                <span class="best">-{{ $discountPercent }}%</span>
            </div>
        @elseif ($isNew)
            <div class="product-badges product-badges-position product-badges-mrg">
                <span class="new">New</span>
            </div>
        @endif
    </div>

    <div class="product-content-wrap">
        @if ($product->category && ! $isCompact)
            <div class="product-category">
                <a href="{{ route('category.filter', $product->category->slug) }}">{{ $product->category->name }}</a>
            </div>
        @endif

        <h2><a href="{{ $productUrl }}">{{ $product->name }}</a></h2>

        <x-rating :value="$product->reviews_avg_rating" />

        @unless ($isCompact)
            <div>
                <span class="font-small text-muted">By <a href="{{ route('search') }}">{{ brand()->siteName() }}</a></span>
            </div>
        @endunless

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
</article>

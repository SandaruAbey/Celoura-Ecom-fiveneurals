@props(['product', 'config'])

@php
    $productUrl = route('product.show', $product->id);
    $image = $product->image ? asset('storage/products/' . $product->image) : asset('assets/img/no-product.png');
@endphp

<article class="row align-items-center hover-up g-3">
    <figure class="col-4 mb-0">
        <a href="{{ $productUrl }}"><img src="{{ $image }}" alt="{{ $product->name }}" loading="lazy" /></a>
    </figure>
    <div class="col-8 mb-0">
        <h6><a href="{{ $productUrl }}">{{ $product->name }}</a></h6>
        <x-rating :value="$product->reviews_avg_rating" />
        <x-price :product="$product" :config="$config" />
    </div>
</article>

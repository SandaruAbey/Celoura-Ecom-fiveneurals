@props(['product', 'config' => null])

@php
    $hasDiscount = $product->discount_price && $product->price > $product->discount_price;
@endphp

<div class="product-price">
    <span>@if ($product->has_variants)<small class="font-xs text-muted fw-500">From </small>@endif{{ money()->show($hasDiscount ? $product->discount_price : $product->price) }}</span>
    @if ($hasDiscount)
        <span class="old-price">{{ money()->show($product->price) }}</span>
    @endif
</div>

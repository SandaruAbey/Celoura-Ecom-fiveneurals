@props(['product'])

{{-- Adds straight away when it can; products with options open the product page to choose them. --}}
@if ($product->canAddDirectly())
    <form class="sf-add-form" method="POST" action="{{ route('cart.add', $product->id) }}" data-cart-action>
        @csrf
        <button type="submit" {{ $attributes }}>{{ $slot }}</button>
    </form>
@else
    <a href="{{ route('product.show', $product->id) }}" {{ $attributes }}>{{ $slot }}</a>
@endif

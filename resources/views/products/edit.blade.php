@push('title')
    Edit {{ $product->name }}
@endpush

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <a class="ad-back" href="{{ route('products') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Products</a>
                <h1 class="ad-page-title">{{ $product->name }}</h1>
            </div>
            <div class="ad-page-actions">
                <a class="btn btn-secondary" href="{{ route('product.show', $product->id) }}" target="_blank" rel="noopener">
                    <i class="bx bx-link-external me-1" aria-hidden="true"></i>Open on the store
                </a>
            </div>
        </header>

        @include('products.form', ['product' => $product])
    </div>
</x-app-layout>

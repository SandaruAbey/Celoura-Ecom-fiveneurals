@push('title')
    Add Product
@endpush

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <a class="ad-back" href="{{ route('products') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Products</a>
                <h1 class="ad-page-title">Add product</h1>
            </div>
        </header>

        @include('products.form')
    </div>
</x-app-layout>

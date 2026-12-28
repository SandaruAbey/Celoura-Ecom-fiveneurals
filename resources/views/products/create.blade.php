@push('title')
    Add Product
@endpush

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('products') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Products</a>
                <h1 class="adm-page-title">Add product</h1>
            </div>
        </header>

        @include('products.form')
    </div>
</x-app-layout>

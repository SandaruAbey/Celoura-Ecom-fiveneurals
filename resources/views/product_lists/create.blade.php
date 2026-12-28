@push('title')
    Add Collection
@endpush

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <a class="ad-back" href="{{ route('collections') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Collections</a>
                <h1 class="ad-page-title">Add collection</h1>
            </div>
        </header>

        @include('product_lists.form')
    </div>
</x-app-layout>

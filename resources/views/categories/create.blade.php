@push('title')
    Add Category
@endpush

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <a class="ad-back" href="{{ route('categories') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Categories</a>
                <h1 class="ad-page-title">Add category</h1>
            </div>
        </header>

        @include('categories.form')
    </div>
</x-app-layout>

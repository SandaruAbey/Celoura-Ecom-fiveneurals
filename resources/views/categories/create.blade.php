@push('title')
    Add Category
@endpush

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('categories') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Categories</a>
                <h1 class="adm-page-title">Add category</h1>
            </div>
        </header>

        @include('categories.form')
    </div>
</x-app-layout>

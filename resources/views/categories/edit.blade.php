@push('title')
    Edit {{ $category->name }}
@endpush

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('categories') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Categories</a>
                <h1 class="adm-page-title">{{ $category->name }}</h1>
            </div>
        </header>

        @include('categories.form', ['category' => $category])
    </div>
</x-app-layout>

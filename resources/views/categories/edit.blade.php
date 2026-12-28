@push('title')
    Edit {{ $category->name }}
@endpush

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <a class="ad-back" href="{{ route('categories') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Categories</a>
                <h1 class="ad-page-title">{{ $category->name }}</h1>
            </div>
        </header>

        @include('categories.form', ['category' => $category])
    </div>
</x-app-layout>

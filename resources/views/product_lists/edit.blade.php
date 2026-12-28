@push('title')
    Edit {{ $collection->name }}
@endpush

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <a class="ad-back" href="{{ route('collections') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Collections</a>
                <h1 class="ad-page-title">{{ $collection->name }}</h1>
            </div>
        </header>

        @include('product_lists.form', ['collection' => $collection])
    </div>
</x-app-layout>

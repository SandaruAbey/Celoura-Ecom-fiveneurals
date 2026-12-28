@push('title')
    Edit {{ $collection->name }}
@endpush

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('collections') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Collections</a>
                <h1 class="adm-page-title">{{ $collection->name }}</h1>
            </div>
        </header>

        @include('product_lists.form', ['collection' => $collection])
    </div>
</x-app-layout>

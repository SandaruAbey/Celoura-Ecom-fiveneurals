@push('title')
    Edit {{ $variation->name }}
@endpush

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <a class="ad-back" href="{{ route('variations') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Variations</a>
                <h1 class="ad-page-title">{{ $variation->name }}</h1>
            </div>
        </header>

        @include('variations.form', ['variation' => $variation])
    </div>
</x-app-layout>

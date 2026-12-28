@push('title')
    Add Currency
@endpush

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <a class="ad-back" href="{{ route('currencies') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Currencies</a>
                <h1 class="ad-page-title">Add currency</h1>
            </div>
        </header>

        @include('configurations.currencies.form')
    </div>
</x-app-layout>

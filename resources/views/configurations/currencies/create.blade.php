@push('title')
    Add Currency
@endpush

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('currencies') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Currencies</a>
                <h1 class="adm-page-title">Add currency</h1>
            </div>
        </header>

        @include('configurations.currencies.form')
    </div>
</x-app-layout>

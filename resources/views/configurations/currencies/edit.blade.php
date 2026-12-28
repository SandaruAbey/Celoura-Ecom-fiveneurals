@push('title')
    Edit {{ $currency->code }}
@endpush

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('currencies') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Currencies</a>
                <h1 class="adm-page-title">{{ $currency->code }} <span class="adm-page-sub d-inline">{{ $currency->name }}</span></h1>
            </div>
        </header>

        @include('configurations.currencies.form', ['currency' => $currency])
    </div>
</x-app-layout>

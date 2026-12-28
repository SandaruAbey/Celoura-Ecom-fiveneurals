@push('title')
    Edit {{ $currency->code }}
@endpush

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <a class="ad-back" href="{{ route('currencies') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Currencies</a>
                <h1 class="ad-page-title">{{ $currency->code }} <span class="ad-page-sub d-inline">{{ $currency->name }}</span></h1>
            </div>
        </header>

        @include('configurations.currencies.form', ['currency' => $currency])
    </div>
</x-app-layout>

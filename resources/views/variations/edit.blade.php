@push('title')
    Edit {{ $variation->name }}
@endpush

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('variations') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Variations</a>
                <h1 class="adm-page-title">{{ $variation->name }}</h1>
            </div>
        </header>

        @include('variations.form', ['variation' => $variation])
    </div>
</x-app-layout>

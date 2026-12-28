@push('title')
    Configurations
@endpush

@php
    $canEdit = auth()->user()->can('update_configuration_management');
@endphp

<x-app-layout>
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <h1 class="ad-page-title">Configurations</h1>
                <p class="ad-page-sub">How the store works for customers. Each section saves on its own.</p>
            </div>
        </header>

        <div class="ad-settings">
            <nav class="ad-settings-nav" aria-label="Configuration sections">
                <ul>
                    @foreach ($sections as $key => [$navLabel, $navIcon, $navHint])
                        <li>
                            <a href="{{ route('configurations', ['section' => $key]) }}" @if ($section === $key) aria-current="page" class="is-active" @endif>
                                <i class="bx {{ $navIcon }}" aria-hidden="true"></i>
                                <span><strong>{{ $navLabel }}</strong><small>{{ $navHint }}</small></span>
                            </a>
                        </li>
                    @endforeach
                    <li>
                        <a href="{{ route('currencies') }}">
                            <i class="bx bx-dollar-circle" aria-hidden="true"></i>
                            <span><strong>Currencies</strong><small>{{ $currencies->pluck('code')->join(', ') }}</small></span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="ad-settings-body">
                @include('configurations.sections.'.$section)
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/admin-forms.js') }}?v={{ filemtime(public_path('assets/js/admin-forms.js')) }}"></script>
        <script>
            // On narrow screens the menu scrolls sideways: bring the open section into view.
            document.querySelector('.ad-settings-nav a.is-active')?.scrollIntoView({ block: 'nearest', inline: 'center' });
        </script>
    @endpush
</x-app-layout>

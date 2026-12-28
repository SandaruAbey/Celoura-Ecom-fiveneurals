{{-- Messages after an action. They hide after a few seconds and wait while the pointer is over them. --}}
@php
    $types = [
        'success' => ['is-ok', 'bx-check-circle'],
        'info' => ['is-info', 'bx-info-circle'],
        'warning' => ['is-warn', 'bx-error'],
        'danger' => ['is-bad', 'bx-error-circle'],
        'error' => ['is-bad', 'bx-error-circle'],
    ];
    $messages = array_filter($types, fn ($type) => session()->has($type), ARRAY_FILTER_USE_KEY);
@endphp

@if ($messages)
    <div class="ad-toasts">
        @foreach ($messages as $type => [$tone, $icon])
            <div class="toast fade show ad-toast {{ $tone }}" role="{{ in_array($type, ['danger', 'error', 'warning']) ? 'alert' : 'status' }}"
                aria-live="{{ in_array($type, ['danger', 'error', 'warning']) ? 'assertive' : 'polite' }}" aria-atomic="true"
                data-bs-delay="{{ in_array($type, ['danger', 'error', 'warning']) ? 10000 : 5000 }}">
                <span class="ad-toast-badge" aria-hidden="true">
                    <i class="bx {{ $icon }} ad-toast-icon"></i>
                </span>
                <div class="ad-toast-text">{{ session($type) }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        @endforeach
    </div>

    @push('scripts')
        <script>
            document.querySelectorAll('.ad-toast').forEach((toast) => new bootstrap.Toast(toast).show());
        </script>
    @endpush
@endif

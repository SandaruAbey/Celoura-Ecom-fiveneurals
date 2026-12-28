@props(['type'])
@php
    [$tone, $icon] = match ($type) {
        'success' => ['is-ok', 'M5 12l4 4L19 6'],
        'info' => ['is-info', 'M12 11v6M12 7v.1'],
        'warning' => ['is-warn', 'M12 7v6M12 17v.1'],
        default => ['is-bad', 'M8 8l8 8M8 16l8-8'],
    };
    $urgent = in_array($type, ['danger', 'error', 'warning']);
@endphp
<div class="toast fade show adm-toast {{ $tone }}" role="{{ $urgent ? 'alert' : 'status' }}"
    aria-live="{{ $urgent ? 'assertive' : 'polite' }}" aria-atomic="true" data-bs-delay="{{ $urgent ? 10000 : 5000 }}">
    <span class="adm-toast-badge" aria-hidden="true">
        <svg class="adm-toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="{{ $icon }}"/>
        </svg>
    </span>
    <div class="adm-toast-text">{{ $slot }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
</div>

@props(['storefront' => false, 'statusMessages' => []])
@php
    $messages = array_filter(['success', 'info', 'warning', 'danger', 'error'], fn ($type) => session()->has($type));
    $statusMessage = $statusMessages[session('status')] ?? ($storefront ? session('status') : null);
    if ($statusMessage === 'verification-link-sent') {
        $statusMessage = __('A new verification link has been sent to your email address.');
    }
@endphp

@if ($messages || $storefront || $statusMessage)
    <div class="adm-toasts {{ $storefront ? 'storefront-toasts' : 'dashboard-toasts' }}" id="toast-container">
        @if ($statusMessage)
            <x-toast type="success">{{ $statusMessage }}</x-toast>
        @endif
        @foreach ($messages as $type)
            <x-toast :type="$type">{{ session($type) }}</x-toast>
        @endforeach
    </div>
    @if ($storefront)
        <template id="cart-toast-success"><x-toast type="success" /></template>
        <template id="cart-toast-danger"><x-toast type="danger" /></template>
    @endif

    @push('scripts')
        <script>
            document.querySelectorAll('#toast-container .adm-toast').forEach((toast) => new bootstrap.Toast(toast).show());
        </script>
    @endpush
@endif

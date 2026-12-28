{{-- Automatically uses the configured brand logo matching the sidebar background contrast. --}}
<img src="{{ brand()->sidebarLogoUrl() }}" alt="{{ brand()->siteName() }}" {{ $attributes->merge(['class' => 'img-fluid']) }} style="max-height: 36px; width: auto; object-fit: contain;">

{{-- The brand panel beside the login and register forms. Hidden below 992 wide, where the header already shows the logo just above the form. --}}
<div class="sf-auth-col is-brand">
    <div class="sf-auth-brand">
        <img src="{{ brand()->storefrontLogoUrl() }}" alt="{{ brand()->siteName() }}" style="max-height: 84px; width: auto; object-fit: contain;">
        <p class="sf-auth-brand-name">{{ brand()->siteName() }}</p>
        <p class="sf-auth-brand-tagline">The Essence of Ceylon</p>
    </div>
</div>

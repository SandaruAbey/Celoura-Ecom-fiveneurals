<form class="adm-settings-body" method="POST" action="{{ route('configurations.contact') }}" id="adEditForm" novalidate data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}">
    @csrf
    @method('PUT')
    <section class="card adm-panel">
        <h2 class="adm-panel-title mb-1">Store contact</h2>
        <p class="adm-panel-note mt-0 mb-4">Shown in the store header and footer, on the Contact page, and in order emails.</p>

        @include('configurations.sections._field', ['name' => 'support_email', 'type' => 'email', 'label' => 'Support email', 'value' => $config->support_email, 'placeholder' => 'hello@yourstore.com'])
        @include('configurations.sections._field', ['name' => 'support_phone', 'type' => 'tel', 'label' => 'Support phone', 'value' => $config->support_phone, 'placeholder' => '+94 77 123 4567', 'help' => 'Include the country code, as customers call from abroad.'])
        @include('configurations.sections._field', ['name' => 'website_url', 'type' => 'url', 'label' => 'Website URL (for sticker QR code)', 'value' => $config->website_url, 'placeholder' => 'https://fiveneurals.com',
            'help' => 'Shown as a scannable QR code on parcel shipping stickers. Leave empty to use the store\'s main URL.'])
        @include('configurations.sections._field', ['name' => 'support_help_center', 'type' => 'url', 'label' => 'Help page link', 'value' => $config->support_help_center, 'placeholder' => 'https://', 'class' => 'mb-0',
            'help' => 'Optional. The "Need help?" link in order emails. Leave empty to use the store\'s Contact page.'])
        @if ($config->support_help_center && preg_match('#^https?://(127\.0\.0\.1|localhost)#', $config->support_help_center))
            <div class="alert alert-warning py-2 mt-3 mb-0" role="alert">This link points to a computer, not the live store, so it does not work for customers. Change it or clear it.</div>
        @endif
    </section>
    @include('configurations.sections._actions')
</form>

@if ($setting?->enable_recaptcha == 1)
    <div class="sf-recaptcha">
        <div class="g-recaptcha" data-sitekey="{{ $setting->recaptcha_site_key }}"></div>
        @error('g-recaptcha-response')<p class="sf-field-error">{{ $message }}</p>@enderror
    </div>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
@endif

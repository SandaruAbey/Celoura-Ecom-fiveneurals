@push('title')
    Settings
@endpush
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/bs-stepper/bs-stepper.css') }}" />
@endpush
<x-app-layout>

    <div class="alertbox">
        @if (session('success'))
            <div class="bs-toast toast fade show" role="alert" aria-live="assertive" aria-atomic="true" id="success-alert">
                <div class="toast-header bg-success">
                    <div class="me-auto fw-semibold">{{ config('app.name') }} Alerts</div>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('info'))
            <div class="bs-toast toast fade show" role="alert" aria-live="assertive" aria-atomic="true" id="success-alert">
                <div class="toast-header bg-info">
                    <div class="me-auto fw-semibold">{{ config('app.name') }} Alerts</div>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">{{ session('info') }}</div>
            </div>
        @endif

        @if (session('warning'))
            <div class="bs-toast toast fade show" role="alert" aria-live="assertive" aria-atomic="true" id="success-alert">
                <div class="toast-header bg-warning">
                    <div class="me-auto fw-semibold">{{ config('app.name') }} Alerts</div>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">{{ session('warning') }}</div>
            </div>
        @endif

        @if (session('danger'))
            <div class="bs-toast toast fade show" role="alert" aria-live="assertive" aria-atomic="true" id="success-alert">
                <div class="toast-header bg-danger">
                    <div class="me-auto fw-semibold">{{ config('app.name') }} Alerts</div>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">{{ session('danger') }}</div>
            </div>
        @endif
    </div>

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <h1 class="ad-page-title">Settings</h1>
                <p class="ad-page-sub">Configure system branding, side menu colors, and authentication options.</p>
            </div>
        </header>

        <div class="card ad-panel p-0 overflow-hidden">
            <div class="bs-stepper wizard-vertical vertical wizard-vertical-icons-example">
            <div class="bs-stepper-header">
                <div class="step" data-target="#general-settings">
                    <button type="button" class="step-trigger">
                        <span class="bs-stepper-circle">
                            <i class='bx bx-home-alt'></i>
                        </span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">General Settings</span>
                            <span class="bs-stepper-subtitle">Setup General Settings</span>
                        </span>
                    </button>
                </div>
                <div class="line"></div>
                <div class="step" data-target="#theme-settings">
                    <button type="button" class="step-trigger">
                        <span class="bs-stepper-circle">
                            <i class='bx bxs-palette'></i>
                        </span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">Theme Settings</span>
                            <span class="bs-stepper-subtitle">Setup Theme Settings</span>
                        </span>
                    </button>
                </div>
                <div class="line"></div>
                <div class="step" data-target="#module-settings">
                    <button type="button" class="step-trigger">
                        <span class="bs-stepper-circle">
                            <i class='bx bxs-objects-horizontal-left'></i>
                        </span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">Module Settings</span>
                            <span class="bs-stepper-subtitle">Setup Module Settings</span>
                        </span>
                    </button>
                </div>
                <div class="line"></div>
                <div class="step" data-target="#auth-settings">
                    <button type="button" class="step-trigger">
                        <span class="bs-stepper-circle">
                            <i class='bx bxs-user-rectangle'></i>
                        </span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">Authentication Settings</span>
                            <span class="bs-stepper-subtitle">Setup User Authentications</span>
                        </span>
                    </button>
                </div>
                <div class="line"></div>
                <div class="step" data-target="#google-auth-settings">
                    <button type="button" class="step-trigger">
                        <span class="bs-stepper-circle">
                            <i class='bx bxl-google'></i>
                        </span>
                        <span class="bs-stepper-label">
                            <span class="bs-stepper-title">Google Sign-In</span>
                            <span class="bs-stepper-subtitle">Setup Google Sign-In</span>
                        </span>
                    </button>
                </div>

            </div>
            <div class="bs-stepper-content">
                @include('settings.partials.general')
                @include('settings.partials.theme')
                @include('settings.partials.module')
                @include('settings.partials.auth')
                @include('settings.partials.google-auth')
            </div>
        </div>
    </div>
    </div>
    <script src="{{ asset('assets/vendor/libs/bs-stepper/bs-stepper.js') }}"></script>
    <script src="{{ asset('assets/js/form-wizard-icons.js') }}"></script>
    <script>
        $("#success-alert").fadeTo(5000, 500).slideUp(500, function () {
            $("#success-alert").slideUp(500);
        });

        // Sync color swatches <-> hex text inputs and update live email preview
        (function () {
            const hexRegex = /^#[0-9A-Fa-f]{6}$/;

            function isDarkHex(hex) {
                const clean = hex.replace('#', '');
                const r = parseInt(clean.slice(0, 2), 16);
                const g = parseInt(clean.slice(2, 4), 16);
                const b = parseInt(clean.slice(4, 6), 16);
                return ((r * 299) + (g * 587) + (b * 114)) / 1000 < 145;
            }

            function updateEmailPreview() {
                const bg = document.getElementById('emailHeaderBg')?.value;
                const text = document.getElementById('emailHeaderText')?.value;
                const accent = document.getElementById('emailAccentColor')?.value;
                const header = document.getElementById('themeEmailPreviewHeader');
                const logo = document.getElementById('themeEmailPreviewLogo');
                const badge = document.getElementById('themeEmailPreviewBadge');
                const btn = document.getElementById('themeEmailPreviewBtn');

                if (header && bg && hexRegex.test(bg)) {
                    header.style.background = bg;
                    if (logo) {
                        logo.src = isDarkHex(bg) ? logo.dataset.logoDark : logo.dataset.logoLight;
                    }
                }
                if (header && text && hexRegex.test(text)) {
                    header.style.color = text;
                }
                if (accent && hexRegex.test(accent)) {
                    if (btn) btn.style.background = accent;
                    if (badge) {
                        badge.style.color = accent;
                        badge.style.background = accent + '26';
                    }
                }
            }

            document.querySelectorAll('.ad-color-swatch').forEach(function (swatch) {
                const target = document.getElementById(swatch.dataset.syncTarget);
                if (!target) return;

                swatch.addEventListener('input', function () {
                    target.value = swatch.value.toUpperCase();
                    updateEmailPreview();
                });

                target.addEventListener('input', function () {
                    const val = target.value.trim();
                    if (hexRegex.test(val)) {
                        swatch.value = val;
                        updateEmailPreview();
                    }
                });
            });
        })();
    </script>
    <script>
        document.getElementById('enable_recaptcha').addEventListener('change', function () {
            let keysDiv = document.getElementById('recaptcha-keys');
            keysDiv.style.display = this.value == '1' ? 'block' : 'none';
        });

        document.getElementById('google_signin_enable').addEventListener('change', function () {
            let container = document.getElementById('google-keys');
            container.style.display = this.value == '1' ? 'block' : 'none';
        });
    </script>
</x-app-layout>
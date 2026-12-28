<!DOCTYPE html>
<html class="no-js" lang="en">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="x-ua-compatible" content="ie=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ brand()->siteName() }} — Online Store</title>
    <meta name="description" content="Shop fresh, curated products online at {{ brand()->siteName() }}." />
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/branding/favicon.svg') }}" />

    {{-- Vendor & Nest v6 Styles --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/2.6.0/uicons-regular-straight/css/uicons-regular-straight.css" />
    <link rel="stylesheet" href="{{ asset('assets/nest/css/plugins/slider-range.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/nest/css/main.css') }}?v=6.0" />
    <link href="{{ asset('assets/css/storefront.css') }}?v={{ filemtime(public_path('assets/css/storefront.css')) }}" rel="stylesheet" />

    @php
        $sfPrimary = brand()->sitePrimaryColor();
        $sfAccent = brand()->siteAccentColor();
        $sfAccentDark = brand()->darken($sfAccent, 0.18);
        $sfAccentSoft = brand()->mixWithWhite($sfAccent, 0.14);
        $sfOnDark = brand()->isDarkColor($sfPrimary) ? '#F5F0E5' : '#17171A';
    @endphp
    <style>
        :root {
            --sf-dark: {{ $sfPrimary }};
            --sf-heading: {{ $sfPrimary }};
            --sf-badge-new: {{ $sfPrimary }};
            --sf-on-dark: {{ $sfOnDark }};
            --sf-primary: {{ $sfAccent }};
            --sf-primary-dark: {{ $sfAccentDark }};
            --sf-accent: {{ $sfAccentDark }};
            --sf-primary-soft: {{ $sfAccentSoft }};
        }
    </style>
</head>

<body>
    @php
        $navCategories = App\Models\Category::where('is_active', true)->orderBy('id', 'desc')->get();
        $categories = $categories ?? $navCategories->take(6);
        $hasActiveDeals = \App\Models\Product::onStore()->activeDeal()->exists();
        $miniCartItems = \App\Models\Cart::current()->where('status', 'pending')->with('product')->latest()->get();
        if (!isset($config)) {
            $config = App\Models\Configuration::first();
        }
        if (!isset($cartItemCount)) {
            $cartItemCount = \App\Models\Cart::current()
                ->where('status', 'pending')
                ->with('product')
                ->count();
        }
    @endphp

    <!-- Toast Notifications -->
    <div class="toast-container no-print" aria-live="polite" aria-atomic="true" id="toast-container">
        @if (session('success'))
            <div class="toast fade show" role="alert" aria-live="assertive" aria-atomic="true" id="success-toast"
                data-bs-autohide="true" data-bs-delay="5000">
                <div class="toast-header sf-toast-head is-success">
                    <i class="fi-rs-check me-2"></i>
                    <strong class="me-auto">Success</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('info'))
            <div class="toast fade show" role="alert" aria-live="assertive" aria-atomic="true" id="info-toast"
                data-bs-autohide="true" data-bs-delay="5000">
                <div class="toast-header sf-toast-head is-info">
                    <i class="fi-rs-info me-2"></i>
                    <strong class="me-auto">Information</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">{{ session('info') }}</div>
            </div>
        @endif

        @if (session('warning'))
            <div class="toast fade show" role="alert" aria-live="assertive" aria-atomic="true" id="warning-toast"
                data-bs-autohide="true" data-bs-delay="5000">
                <div class="toast-header sf-toast-head is-warning">
                    <i class="fi-rs-exclamation me-2"></i>
                    <strong class="me-auto">Warning</strong>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">{{ session('warning') }}</div>
            </div>
        @endif

        @if (session('danger'))
            <div class="toast fade show" role="alert" aria-live="assertive" aria-atomic="true" id="danger-toast"
                data-bs-autohide="true" data-bs-delay="5000">
                <div class="toast-header sf-toast-head is-danger">
                    <i class="fi-rs-cross-circle me-2"></i>
                    <strong class="me-auto">Error</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">{{ session('danger') }}</div>
            </div>
        @endif
    </div>

    @if ($config?->whatsapp_number)
        <a href="https://wa.me/{{ $config->whatsapp_number }}?text=Hello!%20I'm%20interested%20in%20your%20products%20at%20{{ urlencode(brand()->siteName()) }}."
            class="whatsapp-button no-print" target="_blank" rel="noopener noreferrer" aria-label="Contact us on WhatsApp" title="Chat on WhatsApp">
            @include('layouts.partials.sf-icon', ['name' => 'whatsapp'])
        </a>
    @endif

    @include('layouts.partials.storefront-header')

    @yield('content')

    @include('layouts.partials.storefront-footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @include('layouts.partials.cart-script')
    @include('layouts.partials.search-suggestions')
    <script>
        (function () {
            // Header search category selector: omit name when empty so it searches all categories.
            const catSelect = document.getElementById('sfSearchCategorySelect');
            if (catSelect) {
                const syncCatName = function () {
                    if (catSelect.value) {
                        catSelect.setAttribute('name', 'categories[]');
                    } else {
                        catSelect.removeAttribute('name');
                    }
                };
                catSelect.addEventListener('change', syncCatName);
                syncCatName();
            }

            // Browse All Categories dropdown
            const browseBtn = document.getElementById('sfBrowseToggle');
            const browseMenu = document.getElementById('sfBrowseDropdown');
            if (browseBtn && browseMenu) {
                browseBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    const isOpen = browseMenu.classList.toggle('open');
                    browseBtn.setAttribute('aria-expanded', String(isOpen));
                });
                document.addEventListener('click', function (e) {
                    if (!browseMenu.contains(e.target) && !browseBtn.contains(e.target)) {
                        browseMenu.classList.remove('open');
                        browseBtn.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            document.getElementById('sfBrowseMore')?.addEventListener('click', function () {
                const grid = document.getElementById('sfBrowseGrid');
                if (!grid) return;
                const expanded = grid.classList.toggle('is-expanded');
                this.querySelector('span').textContent = expanded ? 'Show less...' : 'Show more...';
            });

            // Mobile menu slide-out drawer
            const mobileDrawer = document.getElementById('sfMobileDrawer');
            const mobileOverlay = document.getElementById('sfMobileOverlay');
            const openMobile = function () {
                mobileDrawer?.classList.add('sidebar-visible');
                mobileOverlay?.classList.add('active');
                document.body.style.overflow = 'hidden';
            };
            const closeMobile = function () {
                mobileDrawer?.classList.remove('sidebar-visible');
                mobileOverlay?.classList.remove('active');
                document.body.style.overflow = '';
            };
            document.querySelectorAll('[data-mobile-menu-open]').forEach(function (btn) {
                btn.addEventListener('click', openMobile);
            });
            document.querySelectorAll('[data-mobile-menu-close]').forEach(function (btn) {
                btn.addEventListener('click', closeMobile);
            });
            mobileOverlay?.addEventListener('click', closeMobile);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeMobile();
            });

            // Sticky nav & Back-to-top button
            const nav = document.getElementById('sfNav');
            const toTop = document.getElementById('sfToTop');
            const onScroll = function () {
                const stuck = window.scrollY >= 200;
                nav?.classList.toggle('stick', stuck);
                toTop?.classList.toggle('is-visible', window.scrollY > 300);
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
            toTop?.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            // Auto-hide Bootstrap toasts
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('.toast').forEach(function (el) {
                    new bootstrap.Toast(el, { autohide: true, delay: 5000 }).show();
                });
            });
        })();
    </script>

    @if (config('neura.chat_url') && config('neura.chat_key'))
        <!-- NEURA chat -->
        <script src="{{ rtrim(config('neura.chat_url'), '/') }}/v1/widget/widget.js" async
                data-neura-key="{{ config('neura.chat_key') }}"></script>
    @elseif (config('services.ai_chat.url'))
        @include('layouts.partials.ai-chat')
    @endif
</body>

</html>

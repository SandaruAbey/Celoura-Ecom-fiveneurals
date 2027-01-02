<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="x-ua-compatible" content="ie=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @include('layouts.partials.seo-head')

    <link rel="icon" type="image/png" href="{{ asset('assets/img/branding/favicon.png') }}" />

    {{-- Fonts & Working FontAwesome 6 Free --}}
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Satisfy&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet"
        href="https://cdn-uicons.flaticon.com/2.6.0/uicons-regular-straight/css/uicons-regular-straight.css" />

    {{-- Bootstrap 5 + Gifoy & Storefront Styles --}}
    <link rel="stylesheet" href="{{ asset('assets/gifoy/css/bootstrap.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/gifoy/css/animate.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/gifoy/css/owl.carousel.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/nest/css/plugins/slider-range.css') }}" />
    <link rel="stylesheet"
        href="{{ asset('assets/css/storefront.css') }}?v={{ filemtime(public_path('assets/css/storefront.css')) }}" />
    <link rel="stylesheet"
        href="{{ asset('assets/gifoy/css/style.css') }}?v={{ filemtime(public_path('assets/gifoy/css/style.css')) }}" />
    <link rel="stylesheet"
        href="{{ asset('assets/css/toasts.css') }}?v={{ filemtime(public_path('assets/css/toasts.css')) }}" />
    <link rel="stylesheet"
        href="{{ asset('assets/css/celoura-gifoy.css') }}?v={{ filemtime(public_path('assets/css/celoura-gifoy.css')) }}" />

    @php
                $sfPrimary = brand()->sitePrimaryColor();
        $sfAccent = brand()->siteAccentColor();
        $sfAccentDark = brand()->darken($sfAccent, 0.16);
        $mixWithWhite = function (string $hex, float $ratio): string {
            $hex = ltrim($hex, '#');
            if (strlen($hex) !== 6) {
                return '#FEEDF7';
            }
            $r = (int) round(hexdec(substr($hex, 0, 2)) * $ratio + 255 * (1 - $ratio));
            $g = (int) round(hexdec(substr($hex, 2, 2)) * $ratio + 255 * (1 - $ratio));
            $b = (int) round(hexdec(substr($hex, 4, 2)) * $ratio + 255 * (1 - $ratio));
            return sprintf('#%02X%02X%02X', $r, $g, $b);
        };
        $sfAccentSoft = strtoupper($sfAccent) === '#F82BA9' ? '#FEEDF7' : $mixWithWhite($sfAccent, 0.12);
        $sfAccentSoftHover = strtoupper($sfAccent) === '#F82BA9' ? '#FCE0F1' : $mixWithWhite($sfAccent, 0.20);
        $sfNavbarBg = brand()->siteNavbarBg();
        $sfNavbarDark = brand()->isDarkColor($sfNavbarBg);
        $sfNavbarText = brand()->siteNavbarTextColor();
        $sfNavbarIconColor = $sfNavbarDark ? '#FFFFFF' : $sfAccent;
        $sfNavbarHover = $sfNavbarDark ? brand()->rgba('#FFFFFF', 0.85) : $sfAccent;
        $sfFooterBg = strtoupper($sfPrimary) === '#160E4B' ? '#1D222B' : $sfPrimary;
    @endphp
    <style>
        :root {
            --color-dark: {{ $sfPrimary }};
            --sf-dark: {{ $sfPrimary }};
            --sf-heading: {{ $sfPrimary }};
            --theme-color: {{ $sfAccent }};
            --sf-primary: {{ $sfAccent }};
            --sf-primary-dark: {{ $sfAccentDark }};
            --nest-brand: {{ $sfAccent }};
            --nest-brand-dark: {{ $sfAccentDark }};
            --theme-color-light: {{ $sfAccentSoft }};
            --sf-primary-soft: {{ $sfAccentSoft }};
            --sf-navbar-bg: {{ $sfNavbarBg }};
            --sf-navbar-text: {{ $sfNavbarText }};
        }

        /* Live Admin Theme Bindings (3D Blush Capsule Shell + Liquid Glass Buttons) */
        .header-top {
            background: linear-gradient(
                180deg,
                rgba(255, 255, 255, 0.92) 0%,
                {{ brand()->rgba($sfAccentSoft, 0.85) }} 55%,
                {{ brand()->rgba($sfAccent, 0.14) }} 100%
            ) !important;
        }
        .header-top-list li, .header-top-list li a, .header-top-social span { color: {{ $sfPrimary }} !important; }
        .header-top-list li i, .header-top-list li a i, .header-top-list li a:hover, .header-top-social a { color: {{ $sfAccent }} !important; }
        .header-top-social a:hover, .header-top-social a:hover i { color: #ffffff !important; }

        .main-navigation .navbar,
        .main-navigation.fixed-top .navbar {
            background-color: {{ $sfNavbarDark ? $sfNavbarBg : $sfAccentSoft }} !important;
            background-image:
                linear-gradient(
                    180deg,
                    {{ brand()->rgba($sfNavbarDark ? $sfNavbarBg : '#FFFFFF', $sfNavbarDark ? 0.90 : 0.88) }} 0%,
                    {{ brand()->rgba($sfNavbarDark ? $sfNavbarBg : $sfAccentSoft, $sfNavbarDark ? 0.86 : 0.82) }} 55%,
                    {{ brand()->rgba($sfNavbarDark ? $sfNavbarBg : $sfAccentSoft, $sfNavbarDark ? 0.88 : 0.84) }} 100%
                ),
                url('{{ asset('assets/img/branding/site-hearts-bg.jpg') }}?v=4') !important;
            background-size: auto, 300px 300px !important;
            background-repeat: no-repeat, repeat !important;
            background-position: center, center !important;
            @if ($sfNavbarDark) border-color: rgba(255, 255, 255, 0.22) !important; @endif
        }
        @if ($sfNavbarDark)
            @media (min-width: 992px) {
                .main-navigation .navbar .nav-link {
                    background: linear-gradient(180deg, rgba(255, 255, 255, 0.16) 0%, rgba(255, 255, 255, 0.08) 100%) !important;
                    border-color: rgba(255, 255, 255, 0.22) !important;
                    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.25), 0 4px 12px rgba(0, 0, 0, 0.16) !important;
                }
                .nav-right-list .list-link,
                .mobile-menu-btn .nav-right-link {
                    background: linear-gradient(180deg, rgba(255, 255, 255, 0.18) 0%, rgba(255, 255, 255, 0.09) 100%) !important;
                    border-color: rgba(255, 255, 255, 0.24) !important;
                }
            }
        @endif
        .main-navigation .navbar .nav-link,
        .main-navigation .navbar .navbar-toggler,
        .main-navigation .navbar .navbar-toggler i {
            color: {{ $sfNavbarText }} !important;
        }
        .main-navigation .navbar .nav-link.active,
        .main-navigation .navbar .nav-link:hover {
            color: {{ $sfNavbarHover }} !important;
        }
        .main-navigation .navbar .nav-link::before {
            background: {{ $sfAccent }} !important;
        }
        .nav-right-list .list-link,
        .mobile-menu-btn .nav-right-link {
            color: {{ $sfNavbarIconColor }} !important;
        }
        .nav-right-list .list-link:hover,
        .mobile-menu-btn .nav-right-link:hover {
            color: #ffffff !important;
        }
        .nav-right-list .list-link span,
        .mobile-menu-btn .nav-right-link span {
            background: {{ $sfAccent }} !important;
            color: #ffffff !important;
        }

        h1, h2, h3, h4, h5, h6,
        .site-title,
        .product-item .product-title a,
        .category-area .category-info .content h4 {
            color: {{ $sfPrimary }};
        }
        .product-item .product-title a:hover,
        .site-title span,
        .text-brand {
            color: {{ $sfAccent }} !important;
        }
        .main-navigation .celoura-brand-script {
            color: {{ brand()->siteBrandNameColor() }} !important;
        }
        .category-area .category-item { background: {{ $sfAccentSoft }}; }
        .category-area .category-item:hover { background: {{ $sfAccentSoftHover }}; }
        .category-area .category-info .icon { background: {{ $sfAccent }}; }
        .category-area .category-item:hover .icon { background: {{ $sfPrimary }}; }
        .product-item .product-img .type.new,
        .product-item .product-cart-btn:hover,
        .theme-btn,
        .button-add-to-cart,
        #scroll-top {
            background: {{ $sfAccent }} !important;
        }
        .theme-btn:hover,
        .button-add-to-cart:hover,
        #scroll-top:hover {
            background: {{ $sfAccentDark }} !important;
        }
        .footer-area {
            background: {{ $sfFooterBg }} !important;
        }
        .footer-widget-title::after,
        .footer-contact li i,
        .footer-social a:hover {
            background: {{ $sfAccent }} !important;
        }
        .footer-social a:hover,
        .footer-social a:hover i {
            color: #ffffff !important;
        }
        .copyright a {
            color: {{ $sfAccent }} !important;
        }
    </style>
    @stack('styles')
</head>

<body>
    @php
                $navCategories = App\Models\Category::where('is_active', true)->withCount([
            'products' => fn($q) =>
                $q->onStore()
        ])->orderBy('name')->get();
        $categories = $categories ?? $navCategories;
        $hasActiveDeals = \App\Models\Product::onStore()->activeDeal()->exists();
        $miniCartItems = \App\Models\Cart::current()->where('status', 'pending')->with([
            'product',
            'variant'
        ])->latest()->get();
        if (!isset($config)) {
            $config = App\Models\Configuration::first();
        }
        if (!isset($cartItemCount)) {
            $cartItemCount = \App\Models\Cart::current()
                ->where('status', 'pending')
                ->count();
        }
    @endphp

    <x-admin-toasts :storefront="true" />

    @if ($config?->whatsapp_number)
        <a
            href="https://wa.me/{{ $config->whatsapp_number }}?text=Hello!%20I'm%20interested%20in%20products%20at%20CelouraOnline."
            class="whatsapp-button no-print" target="_blank" rel="noopener noreferrer"
            aria-label="Contact us on WhatsApp" title="Chat on WhatsApp">
            <i class="fa-brands fa-whatsapp"></i>
        </a>
    @endif

    @include('layouts.partials.storefront-header')

    @yield('content')

    @include('layouts.partials.storefront-footer')

    <a href="#" id="scroll-top" aria-label="Back to top"><i class="fa-solid fa-arrow-up"></i></a>

    <script src="{{ asset('assets/gifoy/js/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('assets/gifoy/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/gifoy/js/owl.carousel.min.js') }}"></script>
    @include('layouts.partials.cart-script')
    @include('layouts.partials.search-suggestions')

    <script>
        (function () {
            // Search Popup toggle
            const searchPopup = document.getElementById('celouraSearchPopup');
            const searchInput = document.getElementById('searchInput');
            document.querySelectorAll('.js-open-search').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    searchPopup?.classList.add('is-open');
                    setTimeout(() => searchInput?.focus(), 60);
                });
            });
            document.querySelectorAll('.js-close-search').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    searchPopup?.classList.remove('is-open');
                });
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') searchPopup?.classList.remove('is-open');
            });

            // Sticky navbar & Scroll-to-top
            const nav = document.getElementById('celouraMainNav');
            const toTop = document.getElementById('scroll-top');
            const onScroll = function () {
                nav?.classList.toggle('fixed-top', window.scrollY > 140);
                toTop?.classList.toggle('is-visible', window.scrollY > 300);
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
            toTop?.addEventListener('click', function (e) {
                e.preventDefault();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        })();
    </script>

    @if (config('neura.chat_url') && config('neura.chat_key'))
        <script src="{{ rtrim(config('neura.chat_url'), '/') }}/v1/widget/widget.js" async
            data-neura-key="{{ config('neura.chat_key') }}"></script>
    @elseif (config('services.ai_chat.url'))
        @include('layouts.partials.ai-chat')
    @endif

    @stack('scripts')
</body>

</html>

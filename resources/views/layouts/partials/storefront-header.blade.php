@php
    $isStaff = auth()->check() && ! auth()->user()->hasRole('user');
    $isCustomer = auth()->check() && auth()->user()->hasRole('user');
    $phoneHref = $config?->support_phone ? 'tel:' . preg_replace('/[^0-9+]/', '', $config->support_phone) : null;
    $supportEmail = $config?->support_email ?: 'celoura.rc@gmail.com';
    $megaMenuBanner = \App\Models\StorefrontPromo::activeByGroup()->get('mega_menu')?->first();
    $logoSrc = brand()->storefrontLogoUrl();
    $miniCartTotal = $miniCartItems->sum(fn ($item) => (float) ($item->price ?? $item->product?->sellingPrice() ?? 0) * (int) $item->quantity);
@endphp

<header class="header no-print">
    <!-- Header Top -->
    <div class="header-top">
        <div class="container">
            <div class="header-top-wrapper">
                <div class="row align-items-center">
                    <div class="col-12 col-md-6 col-lg-6 col-xl-5">
                        <div class="header-top-left">
                            <ul class="header-top-list">
                                <li>
                                    <a href="mailto:{{ $supportEmail }}">
                                        <i class="fa-regular fa-envelope me-1"></i><span class="support-email-address">{{ $supportEmail }}</span><span class="support-email-label">Email</span>
                                    </a>
                                </li>
                                @if ($config?->support_phone)
                                    <li>
                                        <a href="{{ $phoneHref }}">
                                            <i class="fa-solid fa-headset me-1"></i>{{ $config->support_phone }}
                                        </a>
                                    </li>
                                @endif
                                <li class="help d-none d-xl-inline-block">
                                    <a href="{{ route('contact') }}">
                                        <i class="fa-regular fa-circle-question me-1"></i>Need Help?
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-lg-6 col-xl-7">
                        <div class="header-top-right">
                            <ul class="header-top-list">
                                <li>
                                    @if ($isCustomer)
                                        <a href="{{ route('my.profile') }}"><i class="fa-regular fa-user me-1"></i>{{ auth()->user()->name }}</a>
                                    @elseif ($isStaff)
                                        <a href="{{ route('dashboard') }}"><i class="fa-solid fa-gauge-high me-1"></i>Dashboard</a>
                                    @else
                                        <a href="{{ route('login') }}"><i class="fa-solid fa-right-to-bracket me-1"></i>Login</a>
                                    @endif
                                </li>
                                @php
                                    $currencyBarHtml = trim((string) view('layouts.partials.currency-switcher', ['place' => 'bar'])->render());
                                @endphp
                                @if ($currencyBarHtml !== '')
                                    <li>{!! $currencyBarHtml !!}</li>
                                @endif
                                <li class="social d-none d-md-inline-block">
                                    <div class="header-top-social">
                                        <span>Follow Us:</span>
                                        @if ($config?->facebook_url)
                                            <a href="{{ $config->facebook_url }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                                        @endif
                                        @if ($config?->instagram_url)
                                            <a href="{{ $config->instagram_url }}" target="_blank" rel="noopener" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                                        @endif
                                        @if ($config?->tiktok_url)
                                            <a href="{{ $config->tiktok_url }}" target="_blank" rel="noopener" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
                                        @endif
                                        @if ($config?->youtube_url)
                                            <a href="{{ $config->youtube_url }}" target="_blank" rel="noopener" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
                                        @endif
                                        @if ($config?->twitter_url)
                                            <a href="{{ $config->twitter_url }}" target="_blank" rel="noopener" aria-label="X"><i class="fa-brands fa-x-twitter"></i></a>
                                        @endif
                                        @if ($config?->linkedin_url)
                                            <a href="{{ $config->linkedin_url }}" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
                                        @endif
                                        @if ($config?->whatsapp_number)
                                            <a href="https://wa.me/{{ $config->whatsapp_number }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                                        @endif
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Navigation -->
    <div class="main-navigation" id="celouraMainNav">
        <nav class="navbar navbar-expand-lg">
            <div class="container position-relative">
                <a class="navbar-brand celoura-brand-wrap" href="{{ url('/') }}" aria-label="{{ brand()->siteName() }} Home">
                    <span class="celoura-brand-medallion">
                        <img src="{{ $logoSrc }}" alt="{{ brand()->siteName() }}" class="celoura-brand-logo" />
                    </span>
                    <span class="celoura-brand-script">{{ brand()->siteName() }}</span>
                </a>

                <div class="mobile-menu-right d-flex d-lg-none align-items-center gap-2">
                    <div class="mobile-menu-btn d-flex align-items-center gap-2">
                        <a href="#" class="nav-right-link js-open-search" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></a>
                        @unless ($isStaff)
                            <a href="{{ route('cart') }}" class="nav-right-link" aria-label="Cart">
                                <i class="fa-solid fa-bag-shopping"></i>
                                <span data-cart-count data-cart-badge @if ($cartItemCount < 1) hidden @endif>{{ $cartItemCount }}</span>
                            </a>
                        @endunless
                    </div>
                    <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar" aria-controls="offcanvasNavbar" aria-label="Toggle navigation">
                        <span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
                    </button>
                </div>

                <div class="offcanvas offcanvas-start" tabindex="-1" id="offcanvasNavbar" aria-labelledby="offcanvasNavbarLabel">
                    <div class="offcanvas-header">
                        <a href="{{ url('/') }}" class="celoura-brand-wrap" id="offcanvasNavbarLabel">
                            <span class="celoura-brand-medallion">
                                <img src="{{ $logoSrc }}" alt="{{ brand()->siteName() }}" class="celoura-brand-logo" />
                            </span>
                            <span class="celoura-brand-script">{{ brand()->siteName() }}</span>
                        </a>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                    </div>
                    <div class="offcanvas-body">
                        <ul class="navbar-nav justify-content-end flex-grow-1 pe-lg-4">
                            <li class="nav-item">
                                <a class="nav-link {{ request()->is('/') ? 'active' : '' }}" href="{{ url('/') }}">
                                    <i class="fa-solid fa-house d-lg-none mobile-nav-icon"></i>Home
                                </a>
                            </li>

                            <li class="nav-item mega-menu dropdown">
                                <a class="nav-link dropdown-toggle {{ request()->is('category*', 'categories*') ? 'active' : '' }}" href="{{ route('categories.frontend') }}" data-bs-toggle="dropdown">
                                    <span class="d-inline-flex align-items-center gap-2"><i class="fa-solid fa-table-cells-large d-lg-none mobile-nav-icon"></i>All Categories</span>
                                </a>
                                <div class="dropdown-menu fade-down">
                                    <div class="mega-content">
                                        <div class="container-fluid px-lg-0">
                                            <div class="row g-3">
                                                <div class="col-12 col-lg-8">
                                                    <h5 class="mega-menu-title">Shop by Category</h5>
                                                    <div class="row g-2 celoura-nav-categories">
                                                        @foreach ($navCategories as $navCat)
                                                            <div class="col-12 col-lg-4">
                                                                <a class="dropdown-item d-flex align-items-center gap-2 py-2 rounded" href="{{ route('category.filter', $navCat->slug) }}">
                                                                    @if ($navCat->icon_class)
                                                                        <i class="{{ $navCat->icon_class }} text-primary" style="color: var(--theme-color) !important; width: 18px; text-align: center;"></i>
                                                                    @elseif ($navCat->icon)
                                                                        <img src="{{ asset('storage/icons/' . $navCat->icon) }}" alt="" style="width: 18px; height: 18px; object-fit: contain;" />
                                                                    @else
                                                                        <i class="{{ \App\Support\CategoryIcons::fallbackForIndex($loop->index) }}" style="color: var(--theme-color); width: 18px; text-align: center;"></i>
                                                                    @endif
                                                                    <span>{{ $navCat->name }}</span>
                                                                </a>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    <div class="mt-3">
                                                        <a href="{{ route('categories.frontend') }}" class="small fw-bold" style="color: var(--theme-color);">
                                                            View All Categories <i class="fa-solid fa-arrow-right ms-1"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                                @if ($megaMenuBanner)
                                                    <div class="col-12 col-lg-4 d-none d-lg-block">
                                                        <div class="mega-menu-img">
                                                            <a href="{{ $megaMenuBanner->link_url ?: route('search') }}">
                                                                <img src="{{ $megaMenuBanner->imageUrl() }}" alt="{{ $megaMenuBanner->title ?: 'Featured Gifts' }}" class="rounded-3 w-100" style="max-height: 240px; object-fit: cover;">
                                                            </a>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link {{ request()->is('search*') && ! request('deals') ? 'active' : '' }}" href="{{ route('search') }}">
                                    <i class="fa-solid fa-bag-shopping d-lg-none mobile-nav-icon"></i>Shop
                                </a>
                            </li>

                            @if ($hasActiveDeals)
                                <li class="nav-item">
                                    <a class="nav-link {{ request('deals') ? 'active' : '' }}" href="{{ route('search', ['deals' => 1]) }}">
                                        <i class="fa-solid fa-fire mobile-nav-icon me-lg-1" style="color: var(--theme-color);"></i>Hot Deals
                                    </a>
                                </li>
                            @endif

                            <li class="nav-item">
                                <a class="nav-link {{ request()->is('about') ? 'active' : '' }}" href="{{ route('about') }}">
                                    <i class="fa-regular fa-heart d-lg-none mobile-nav-icon"></i>About
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link {{ request()->is('contact') ? 'active' : '' }}" href="{{ route('contact') }}">
                                    <i class="fa-regular fa-envelope d-lg-none mobile-nav-icon"></i>Contact
                                </a>
                            </li>

                            <li class="nav-item d-lg-none mobile-drawer-account">
                                @auth
                                    @php
                                        $mobileUser = auth()->user();
                                        $mobileAvatar = $mobileUser->avatarUrl();
                                        $mobileInitial = strtoupper(substr(trim($mobileUser->name ?: 'U'), 0, 1));
                                        $mobileRoleRaw = $mobileUser->getRoleNames()->first() ?: ($isCustomer ? 'Customer' : 'Staff');
                                        $mobileRoleLower = strtolower(trim($mobileRoleRaw));
                                        $mobileRoleLabel = match ($mobileRoleLower) {
                                            'user' => 'Customer',
                                            'superadmin', 'super-admin', 'super_admin' => 'Super Admin',
                                            default => ucwords(str_replace(['_', '-'], ' ', $mobileRoleRaw)),
                                        };
                                    @endphp
                                    <div class="mobile-account-card">
                                        <div class="mobile-account-user">
                                            @if ($mobileAvatar)
                                                <img src="{{ $mobileAvatar }}" alt="{{ $mobileUser->name }}" class="mobile-account-avatar">
                                            @else
                                                <span class="mobile-account-avatar is-initial">{{ $mobileInitial }}</span>
                                            @endif
                                            <div class="mobile-account-meta">
                                                <div class="mobile-account-name">{{ $mobileUser->name }}</div>
                                                <div class="mobile-account-role">{{ $mobileRoleLabel }}</div>
                                                <div class="mobile-account-email">{{ $mobileUser->email }}</div>
                                            </div>
                                        </div>
                                        <div class="mobile-account-links">
                                            @if ($isCustomer)
                                                <a class="nav-link {{ request()->is('my-profile*') ? 'active' : '' }}" href="{{ route('my.profile') }}">
                                                    <i class="fa-regular fa-user mobile-nav-icon"></i>My Profile
                                                </a>
                                                <a class="nav-link {{ request()->is('my-orders*') ? 'active' : '' }}" href="{{ route('my.orders') }}">
                                                    <i class="fa-solid fa-box mobile-nav-icon"></i>My Orders
                                                </a>
                                            @else
                                                <a class="nav-link" href="{{ route('dashboard') }}">
                                                    <i class="fa-solid fa-gauge-high mobile-nav-icon"></i>Dashboard
                                                </a>
                                                <a class="nav-link" href="{{ route('profile.edit') }}">
                                                    <i class="fa-regular fa-user mobile-nav-icon"></i>My Profile
                                                </a>
                                            @endif
                                            <form method="POST" action="{{ route('logout') }}">
                                                @csrf
                                                <button type="submit" class="nav-link w-100 border-0 bg-transparent text-danger">
                                                    <i class="fa-solid fa-right-from-bracket mobile-nav-icon text-danger"></i>Logout
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @else
                                    <div class="mobile-account-card">
                                        <div class="mobile-account-links">
                                            <a class="nav-link" href="{{ route('login') }}">
                                                <i class="fa-solid fa-right-to-bracket mobile-nav-icon"></i>Login
                                            </a>
                                            @if (Route::has('register'))
                                                <a class="nav-link" href="{{ route('register') }}">
                                                    <i class="fa-regular fa-user mobile-nav-icon"></i>Create Account
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endauth
                            </li>
                        </ul>

                        <!-- Right Action Icons -->
                        <div class="nav-right d-none d-lg-flex">
                            <ul class="nav-right-list">
                                <li>
                                    <a href="#" class="list-link js-open-search" aria-label="Search products" title="Search">
                                        <i class="fa-solid fa-magnifying-glass"></i>
                                    </a>
                                </li>
                                <li class="dropdown-account">
                                    <a href="{{ $isCustomer ? route('my.profile') : ($isStaff ? route('dashboard') : route('login')) }}" class="list-link" aria-label="Account" title="Account">
                                        <i class="fa-regular fa-user"></i>
                                    </a>
                                    <div class="dropdown-account-menu">
                                        @auth
                                            <div class="dropdown-account-header">
                                                <div class="dropdown-account-name">{{ auth()->user()->name }}</div>
                                                <div class="dropdown-account-email">{{ auth()->user()->email }}</div>
                                            </div>
                                            <ul class="dropdown-account-list">
                                                @if ($isCustomer)
                                                    <li>
                                                        <a href="{{ route('my.profile') }}">
                                                            <i class="fa-regular fa-user" aria-hidden="true"></i>
                                                            <span>My Profile</span>
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a href="{{ route('my.orders') }}">
                                                            <i class="fa-solid fa-box" aria-hidden="true"></i>
                                                            <span>My Orders</span>
                                                        </a>
                                                    </li>
                                                @else
                                                    <li>
                                                        <a href="{{ route('dashboard') }}">
                                                            <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
                                                            <span>Dashboard</span>
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a href="{{ route('profile.edit') }}">
                                                            <i class="fa-regular fa-user" aria-hidden="true"></i>
                                                            <span>My Profile</span>
                                                        </a>
                                                    </li>
                                                @endif
                                                <li class="dropdown-account-divider" aria-hidden="true"></li>
                                                <li>
                                                    <form method="POST" action="{{ route('logout') }}">
                                                        @csrf
                                                        <button type="submit" class="is-danger">
                                                            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                                            <span>Logout</span>
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        @else
                                            <div class="dropdown-account-header">
                                                <div class="dropdown-account-name">Welcome</div>
                                                <div class="dropdown-account-email">Sign in to manage orders &amp; profile</div>
                                            </div>
                                            <ul class="dropdown-account-list">
                                                <li>
                                                    <a href="{{ route('login') }}">
                                                        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                                                        <span>Login</span>
                                                    </a>
                                                </li>
                                                @if (\Illuminate\Support\Facades\Route::has('register'))
                                                    <li>
                                                        <a href="{{ route('register') }}">
                                                            <i class="fa-regular fa-user" aria-hidden="true"></i>
                                                            <span>Create Account</span>
                                                        </a>
                                                    </li>
                                                @endif
                                            </ul>
                                        @endauth
                                    </div>
                                </li>
                                @unless ($isStaff)
                                    <li class="dropdown-cart">
                                        <a href="{{ route('cart') }}" class="list-link shop-cart" aria-label="Cart" title="Cart">
                                            <i class="fa-solid fa-bag-shopping"></i>
                                            <span data-cart-count data-cart-badge @if ($cartItemCount < 1) hidden @endif>{{ $cartItemCount }}</span>
                                        </a>
                                        <div class="dropdown-cart-menu" id="sfMiniCart">
                                            @include('layouts.partials.mini-cart')
                                        </div>
                                    </li>
                                @endunless
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </div>
</header>

<!-- Search Popup -->
<div class="search-popup no-print" id="celouraSearchPopup" role="dialog" aria-label="Search CelouraOnline">
    <button type="button" class="close-search js-close-search" aria-label="Close search"><i class="fa-solid fa-xmark"></i></button>
    <div class="search-popup-inner search-container">
        <form action="{{ route('search') }}" method="GET" role="search">
            <div class="form-group">
                <input type="search" name="q" id="searchInput" class="form-control"
                    value="{{ is_string(request('q')) ? request('q') : '' }}"
                    placeholder="Search gift boxes, fancy items, women's jewelry, handbags..." autocomplete="off" required />
                <button type="submit" aria-label="Submit search"><i class="fa-solid fa-magnifying-glass"></i></button>
            </div>
        </form>
        <div class="suggestions-dropdown" id="suggestionsDropdown"></div>
    </div>
</div>

@php
    $selectedCategory = (array) request('categories', []);
    $selectedCategory = count($selectedCategory) === 1 ? reset($selectedCategory) : null;
    $isStaff = auth()->check() && ! auth()->user()->hasRole('user');
    $isCustomer = auth()->check() && auth()->user()->hasRole('user');
    $phoneHref = $config?->support_phone ? 'tel:' . preg_replace('/[^0-9+]/', '', $config->support_phone) : null;
    $nestCatIcons = [
        'assets/nest/imgs/theme/icons/category-1.svg',
        'assets/nest/imgs/theme/icons/category-2.svg',
        'assets/nest/imgs/theme/icons/category-3.svg',
        'assets/nest/imgs/theme/icons/category-4.svg',
        'assets/nest/imgs/theme/icons/category-5.svg',
        'assets/nest/imgs/theme/icons/category-6.svg',
        'assets/nest/imgs/theme/icons/category-7.svg',
        'assets/nest/imgs/theme/icons/category-8.svg',
        'assets/nest/imgs/theme/icons/category-9.svg',
        'assets/nest/imgs/theme/icons/category-10.svg',
    ];
@endphp

<header class="header-area header-style-1 header-height-2 no-print">
    <!-- Top Info Bar (Desktop) -->
    <div class="header-top header-top-ptb-1 d-none d-lg-block">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-xl-3 col-lg-4">
                    <div class="header-info">
                        <ul>
                            <li><a href="{{ route('about') }}">About Us</a></li>
                            <li><a href="{{ $isCustomer ? route('my.profile') : ($isStaff ? route('dashboard') : route('login')) }}">My Account</a></li>
                            @if ($isCustomer)
                                <li><a href="{{ route('my.orders') }}">Order Tracking</a></li>
                            @endif
                            <li><a href="{{ route('contact') }}">Contact</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-xl-5 col-lg-4">
                    <div class="text-center">
                        <span class="text-brand fw-600">100% Secure delivery &bull; Fresh arrivals daily at Vendra</span>
                    </div>
                </div>
                <div class="col-xl-4 col-lg-4">
                    <div class="header-info header-info-right">
                        <ul>
                            @if ($config?->support_phone)
                                <li>Need help? Call Us: <a href="{{ $phoneHref }}"><strong class="text-brand">{{ $config->support_phone }}</strong></a></li>
                            @endif
                            <li>@include('layouts.partials.currency-switcher', ['place' => 'bar'])</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Middle Bar: Logo, Search, Actions (Desktop) -->
    <div class="header-middle header-middle-ptb-1 d-none d-lg-block">
        <div class="container">
            <div class="header-wrap">
                <div class="logo logo-width-1">
                    <a href="/" class="vendra-brand-link" aria-label="Vendra Home">
                        <img class="vendra-brand-mark" src="{{ brand()->storefrontLogoUrl() }}" alt="Vendra" />
                        <span class="vendra-brand-text-wrap">
                            <span class="vendra-brand-name">Vendra</span>
                            <span class="vendra-brand-tag">Smart Commerce</span>
                        </span>
                    </a>
                </div>
                <div class="header-right">
                    <div class="search-style-2 search-container">
                        <form method="GET" action="{{ route('search') }}" role="search">
                            <select class="vendra-search-cat" id="sfSearchCategorySelect" aria-label="Filter by category" @if ($selectedCategory) name="categories[]" @endif>
                                <option value="">All Categories</option>
                                @foreach ($navCategories as $navCategory)
                                    <option value="{{ $navCategory->name }}" @selected($selectedCategory === $navCategory->name)>{{ $navCategory->name }}</option>
                                @endforeach
                            </select>
                            <input type="search" name="q" id="searchInput"
                                value="{{ is_string(request('q')) ? request('q') : '' }}"
                                placeholder="Search for items..." aria-label="Search products" autocomplete="off" />
                            <button type="submit" class="vendra-search-submit" aria-label="Search">
                                <i class="fi-rs-search"></i>
                            </button>
                        </form>
                        <div class="suggestions-dropdown" id="suggestionsDropdown"></div>
                    </div>

                    <div class="header-action-right">
                        <div class="header-action-2">
                            <div class="header-action-icon-2">
                                <a class="mini-cart-icon" href="{{ route('cart') }}" aria-label="Cart">
                                    <img alt="Cart" src="{{ asset('assets/nest/imgs/theme/icons/icon-cart.svg') }}" />
                                    <span class="pro-count blue" id="cartCount" data-cart-badge @if ($cartItemCount < 1) hidden @endif>{{ $cartItemCount }}</span>
                                </a>
                                <a href="{{ route('cart') }}"><span class="lable">Cart</span></a>
                                @unless ($isStaff)
                                    <div class="cart-dropdown-wrap cart-dropdown-hm2" id="sfMiniCart">
                                        @include('layouts.partials.mini-cart')
                                    </div>
                                @endunless
                            </div>

                            <div class="header-action-icon-2">
                                <a href="{{ $isCustomer ? route('my.profile') : ($isStaff ? route('dashboard') : route('login')) }}" aria-label="Account">
                                    <img alt="Account" src="{{ asset('assets/nest/imgs/theme/icons/icon-user.svg') }}" />
                                </a>
                                <a href="{{ $isCustomer ? route('my.profile') : ($isStaff ? route('dashboard') : route('login')) }}">
                                    <span class="lable ml-0">Account</span>
                                </a>
                                <div class="cart-dropdown-wrap cart-dropdown-hm2 account-dropdown">
                                    @auth
                                        <p class="account-user-heading">{{ auth()->user()->name }}</p>
                                        <ul>
                                            @if ($isStaff)
                                                <li><a href="{{ route('dashboard') }}"><i class="fi fi-rs-settings-sliders mr-10"></i>Dashboard</a></li>
                                            @endif
                                            @if ($isCustomer)
                                                <li><a href="{{ route('my.profile') }}"><i class="fi fi-rs-user mr-10"></i>My Account</a></li>
                                                <li><a href="{{ route('my.orders') }}"><i class="fi fi-rs-location-alt mr-10"></i>Order Tracking</a></li>
                                            @endif
                                            <li>
                                                <form method="POST" action="{{ route('logout') }}">
                                                    @csrf
                                                    <button type="submit"><i class="fi fi-rs-sign-out mr-10"></i>Sign out</button>
                                                </form>
                                            </li>
                                        </ul>
                                    @else
                                        <ul>
                                            <li><a href="{{ route('login') }}"><i class="fi fi-rs-user mr-10"></i>Login</a></li>
                                            <li><a href="{{ route('register') }}"><i class="fi fi-rs-user-add mr-10"></i>Register</a></li>
                                        </ul>
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Sticky Navigation Bar (Desktop + Mobile Header Bar) -->
    <div class="header-bottom header-bottom-bg-color sticky-bar" id="sfNav">
        <div class="container">
            <div class="header-wrap header-space-between position-relative">
                <!-- Mobile Burger (Left) -->
                <div class="header-action-icon-2 d-block d-lg-none">
                    <button type="button" class="burger-icon burger-icon-white border-0 bg-transparent p-0"
                        data-mobile-menu-open aria-label="Open menu">
                        <span class="burger-icon-top"></span>
                        <span class="burger-icon-mid"></span>
                        <span class="burger-icon-bottom"></span>
                    </button>
                </div>

                <!-- Mobile Centered Vendra Logo -->
                <div class="logo logo-width-1 d-block d-lg-none">
                    <a href="/" class="vendra-brand-link" aria-label="Vendra Home">
                        <img class="vendra-brand-mark" src="{{ brand()->storefrontLogoUrl() }}" alt="Vendra" />
                        <span class="vendra-brand-name">Vendra</span>
                    </a>
                </div>

                <!-- Desktop Nav -->
                <div class="header-nav d-none d-lg-flex">
                    <div class="main-categori-wrap d-none d-lg-block">
                        <a class="categories-button-active" href="#" id="sfBrowseToggle" aria-expanded="false">
                            <span class="fi-rs-apps"></span> <span class="et">Browse</span> All Categories
                            <i class="fi-rs-angle-down"></i>
                        </a>
                        <div class="categories-dropdown-wrap categories-dropdown-active-large font-heading" id="sfBrowseDropdown">
                            <div class="categori-dropdown-inner" id="sfBrowseGrid">
                                @forelse ($navCategories as $navCategory)
                                    <a class="@if ($loop->index >= 10) is-extra @endif"
                                        href="{{ route('category.filter', $navCategory->slug) }}">
                                        @if ($navCategory->icon)
                                            <img src="{{ asset('storage/icons/' . $navCategory->icon) }}" alt="" />
                                        @else
                                            <img src="{{ asset($nestCatIcons[$loop->index % count($nestCatIcons)]) }}" alt="" />
                                        @endif
                                        <span>{{ $navCategory->name }}</span>
                                    </a>
                                @empty
                                    <p class="mb-0 text-muted font-sm">Categories are coming soon.</p>
                                @endforelse
                            </div>
                            @if ($navCategories->count() > 10)
                                <button type="button" class="more_categories" id="sfBrowseMore">
                                    <i class="fi-rs-plus-small"></i>
                                    <span>Show more...</span>
                                </button>
                            @else
                                <a class="more_categories" href="{{ route('categories.frontend') }}">
                                    <i class="fi-rs-apps"></i>
                                    <span>View all categories</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="main-menu main-menu-padding-1 main-menu-lh-2 d-none d-lg-block font-heading">
                        <nav aria-label="Main navigation">
                            <ul>
                                @if ($hasActiveDeals)
                                    <li class="hot-deals">
                                        <img src="{{ asset('assets/nest/imgs/theme/icons/icon-hot.svg') }}" alt="hot deals" />
                                        <a class="@if (request()->boolean('deals')) active @endif" href="{{ route('search', ['deals' => 1]) }}">Deals</a>
                                    </li>
                                @endif
                                <li><a class="@if (request()->is('/')) active @endif" href="/">Home</a></li>
                                <li><a class="@if (request()->is('about')) active @endif" href="{{ route('about') }}">About</a></li>
                                <li><a class="@if ((request()->is('search*') && ! request()->boolean('deals')) || request()->is('product/*', 'category/*')) active @endif" href="{{ route('search') }}">Shop</a></li>
                                <li><a class="@if (request()->is('categories/list')) active @endif" href="{{ route('categories.frontend') }}">Categories</a></li>
                                @if ($isCustomer)
                                    <li><a class="@if (request()->is('my-orders*')) active @endif" href="{{ route('my.orders') }}">My Orders</a></li>
                                @endif
                                @if ($isStaff)
                                    <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
                                @endif
                                <li><a class="@if (request()->is('contact')) active @endif" href="{{ route('contact') }}">Contact</a></li>
                            </ul>
                        </nav>
                    </div>
                </div>

                <!-- Desktop Support Hotline -->
                @if ($phoneHref)
                    <div class="hotline d-none d-lg-flex">
                        <img src="{{ asset('assets/nest/imgs/theme/icons/icon-headphone.svg') }}" alt="hotline" />
                        <p><a href="{{ $phoneHref }}" class="text-brand">{{ $config->support_phone }}</a><span>Customer Support</span></p>
                    </div>
                @endif

                <!-- Mobile Right Actions (Account + Cart) -->
                <div class="header-action-right d-block d-lg-none">
                    <div class="header-action-2">
                        <div class="header-action-icon-2">
                            <a href="{{ $isCustomer ? route('my.profile') : ($isStaff ? route('dashboard') : route('login')) }}" aria-label="Account">
                                <img alt="Account" src="{{ asset('assets/nest/imgs/theme/icons/icon-user.svg') }}" />
                            </a>
                        </div>
                        <div class="header-action-icon-2">
                            <a class="mini-cart-icon" href="{{ route('cart') }}" aria-label="Cart">
                                <img alt="Cart" src="{{ asset('assets/nest/imgs/theme/icons/icon-cart.svg') }}" />
                                <span class="pro-count white" data-cart-badge @if ($cartItemCount < 1) hidden @endif>{{ $cartItemCount }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Mobile Slide-Out Menu Drawer -->
<div class="mobile-header-overlay no-print" id="sfMobileOverlay"></div>
<div class="mobile-header-active mobile-header-wrapper-style no-print" id="sfMobileDrawer">
    <div class="mobile-header-wrapper-inner">
        <div class="mobile-header-top">
            <div class="mobile-header-logo">
                <a href="/" class="vendra-brand-link">
                    <img class="vendra-brand-mark" src="{{ brand()->storefrontLogoUrl() }}" alt="Vendra" />
                    <span class="vendra-brand-name">Vendra</span>
                </a>
            </div>
            <div class="mobile-menu-close close-style-wrap close-style-position-inherit">
                <button type="button" class="close-style search-close" data-mobile-menu-close aria-label="Close menu">
                    <i class="icon-top"></i>
                    <i class="icon-bottom"></i>
                </button>
            </div>
        </div>
        <div class="mobile-header-content-area">
            <div class="mobile-search search-style-3 mobile-header-border">
                <form method="GET" action="{{ route('search') }}" role="search">
                    <input type="search" name="qmobile" value="{{ is_string(request('q')) ? request('q') : (is_string(request('qmobile')) ? request('qmobile') : '') }}" placeholder="Search for items..." aria-label="Search products" />
                    <button type="submit" aria-label="Search"><i class="fi-rs-search"></i></button>
                </form>
            </div>

            <div class="mobile-menu-wrap mobile-header-border">
                <nav aria-label="Mobile navigation">
                    <ul class="mobile-menu font-heading">
                        <li><a class="@if (request()->is('/')) active @endif" href="/">Home</a></li>
                        <li><a class="@if (request()->is('search*')) active @endif" href="{{ route('search') }}">Shop All Products</a></li>
                        <li><a class="@if (request()->is('categories/list')) active @endif" href="{{ route('categories.frontend') }}">Categories</a></li>
                        @if ($hasActiveDeals)
                            <li><a class="@if (request()->boolean('deals')) active @endif" href="{{ route('search', ['deals' => 1]) }}">Hot Deals</a></li>
                        @endif
                        <li><a class="@if (request()->is('cart*')) active @endif" href="{{ route('cart') }}">Cart ({{ $cartItemCount }})</a></li>
                        <li><a class="@if (request()->is('about')) active @endif" href="{{ route('about') }}">About Us</a></li>
                        <li><a class="@if (request()->is('contact')) active @endif" href="{{ route('contact') }}">Contact</a></li>
                        @auth
                            @if ($isStaff)
                                <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
                            @endif
                            @if ($isCustomer)
                                <li><a class="@if (request()->is('my-profile*')) active @endif" href="{{ route('my.profile') }}">My Account</a></li>
                                <li><a class="@if (request()->is('my-orders*')) active @endif" href="{{ route('my.orders') }}">My Orders</a></li>
                            @endif
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="mobile-logout-btn">Sign out</button>
                                </form>
                            </li>
                        @else
                            <li><a href="{{ route('login') }}">Log In</a></li>
                            <li><a href="{{ route('register') }}">Register</a></li>
                        @endauth
                    </ul>
                </nav>
            </div>

            @if ($navCategories->isNotEmpty())
                <div class="mobile-header-border pb-15 mb-15">
                    <h6 class="mb-10">Shop by Category</h6>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($navCategories->take(10) as $navCategory)
                            <a href="{{ route('category.filter', $navCategory->slug) }}" class="badge bg-light text-dark border fw-600 px-3 py-2 text-decoration-none">
                                {{ $navCategory->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mobile-header-info-wrap">
                <div class="single-mobile-header-info">
                    @include('layouts.partials.currency-switcher', ['place' => 'header'])
                </div>
                @if ($phoneHref)
                    <div class="single-mobile-header-info">
                        <a href="{{ $phoneHref }}"><i class="fi-rs-headphones"></i> {{ $config->support_phone }}</a>
                    </div>
                @endif
                @if ($config?->support_email)
                    <div class="single-mobile-header-info">
                        <a href="mailto:{{ $config->support_email }}"><i class="fi-rs-envelope"></i> {{ $config->support_email }}</a>
                    </div>
                @endif
            </div>

            <div class="site-copyright mt-20">&copy; {{ date('Y') }} Vendra. All rights reserved.</div>
        </div>
    </div>
</div>

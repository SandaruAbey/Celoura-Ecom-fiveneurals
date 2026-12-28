<!DOCTYPE html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed" dir="ltr" data-theme="theme-default"
    data-assets-path="{{ asset('assets') }}/" data-template="vertical-menu-template">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ brand()->siteName() }} | @stack('title')</title>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/branding/favicon.svg') }}" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600;700&family=Figtree:wght@400;500;600;700&display=swap"
        rel="stylesheet" />

    <!-- Icons -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/fontawesome.css') }}" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/rtl/core.css') }}" class="template-customizer-core-css" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/rtl/theme-default.css') }}" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}?v={{ filemtime(public_path('assets/css/demo.css')) }}" />

    <!-- Vendors CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />

    <!-- Page CSS -->
    @stack('styles')

    <link rel="stylesheet" href="{{ asset('assets/css/toasts.css') }}?v={{ filemtime(public_path('assets/css/toasts.css')) }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ filemtime(public_path('assets/css/admin.css')) }}" />

    @php
        $bNavBg = brand()->navBgColor();
        $bNavText = brand()->navTextColor();
        $bNavBrand = brand()->navBrandTextColor();
        $bAccent = brand()->accentColor();
        $bNavIsDark = brand()->isDarkColor($bNavBg);
    @endphp
    <style>
        :root {
            --ad-accent: {{ $bAccent }};
            --ad-cinnamon: {{ $bAccent }};
            --ad-cinnamon-dark: {{ brand()->darken($bAccent, 0.16) }};
            --ad-cinnamon-soft: {{ brand()->rgba($bAccent, 0.12) }};
        }
        #layout-menu.menu-vertical {
            background-color: {{ $bNavBg }} !important;
        }
        #layout-menu .app-brand-text.demo {
            color: {{ $bNavBrand }} !important;
        }
        #layout-menu .menu-inner .menu-item > .menu-link {
            color: {{ $bNavText }};
        }
        #layout-menu .menu-inner .menu-item > .menu-link .menu-icon {
            color: {{ $bNavText }};
            opacity: 0.85;
        }
        #layout-menu .menu-inner .menu-item.active > .menu-link .menu-icon {
            color: {{ $bAccent }} !important;
            opacity: 1;
        }
        @if ($bNavIsDark)
        #layout-menu .menu-inner .menu-item:not(.active) > .menu-link:hover {
            color: #FFFFFF;
            background-color: rgba(255, 255, 255, 0.10);
        }
        #layout-menu .menu-header .menu-header-text {
            color: {{ $bNavText }};
            opacity: 0.72;
        }
        #layout-menu .ad-sidebar-action-btn {
            color: {{ $bNavText }};
        }
        #layout-menu .ad-sidebar-action-btn:hover {
            background-color: rgba(255, 255, 255, 0.12);
            color: #FFFFFF;
        }
        #layout-menu .ad-sidebar-user {
            border-top-color: rgba(255, 255, 255, 0.12);
        }
        @endif
        .ad-store-card-icon {
            background: {{ brand()->rgba($bAccent, 0.12) }};
            color: {{ $bAccent }};
        }
        .ad-nav-badge-dot,
        .ad-notif-unread-dot {
            background: {{ $bAccent }};
        }
        .ad-notif-pill {
            background: {{ brand()->rgba($bAccent, 0.12) }};
            color: {{ $bAccent }};
        }
        .badge.bg-primary,
        .bg-label-primary {
            color: {{ $bAccent }} !important;
            background-color: {{ brand()->rgba($bAccent, 0.12) }} !important;
        }
    </style>

    <!-- Helpers -->
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}"></script>

    {{-- In the head, because pages run their own scripts inside the content. Do not load these again on a page. --}}
    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
</head>

<body>
    <x-admin-toasts :status-messages="['profile-updated' => __('Profile saved.'), 'password-updated' => __('Password updated.')]" />
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->

            <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
                <div class="app-brand demo">
                    <a href="/dashboard" class="app-brand-link">
                        <span class="app-brand-logo demo">
                            <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                        </span>
                        <span class="app-brand-text demo menu-text fw-bold ms-2">{{ brand()->siteName() }}</span>
                    </a>
                    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
                        <i class="bx bx-chevron-left bx-sm align-middle"></i>
                    </a>
                </div>

                <div class="ad-store-card-wrap px-3 pb-2 pt-1">
                    <div class="ad-store-card">
                        <span class="ad-store-card-icon">
                            <i class="bx bx-store-alt"></i>
                        </span>
                        <div class="ad-store-card-info">
                            <span class="ad-store-card-name">{{ brand()->siteName() }}</span>
                            <span class="ad-store-card-desc">Connected store</span>
                        </div>
                        <a href="{{ url('/') }}" target="_blank" rel="noopener" class="ad-store-card-link" title="Open storefront">
                            <i class="bx bx-chevron-right"></i>
                        </a>
                    </div>
                </div>

                <div class="menu-inner-shadow"></div>

                <ul class="menu-inner py-1">
                    <li class="menu-item {{ Request::is('dashboard*') ? 'active' : '' }}">
                        <a href="/dashboard" class="menu-link">
                            <i class='menu-icon bx bx-grid-alt'></i>
                            <div data-i18n="Support">Dashboard</div>
                        </a>
                    </li>

                    @can('order_management')
                        @if (systemControl()->featureEnabled('orders'))
                            <li class="menu-item {{ Request::is('orders*') ? 'active' : '' }}">
                                <a href="{{route('orders')}}" class="menu-link">
                                    <i class='menu-icon bx bx-shopping-bag'></i>
                                    <div data-i18n="Support">Orders</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('orders'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('external_sale_management')
                        @if (systemControl()->featureEnabled('external_sales'))
                            @can('view_external_sale_management')
                                <li class="menu-item {{ Request::is('external-sales') || Request::is('external-sales/create') || Request::is('external-sales/*/edit') ? 'active' : '' }}">
                                    <a href="{{ route('external-sales.index') }}" class="menu-link">
                                        <i class='menu-icon bx bx-store'></i>
                                        <div data-i18n="Support">External Sales</div>
                                        @unless (systemControl()->isFeatureEnabledRaw('external_sales'))
                                            <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                        @endunless
                                    </a>
                                </li>
                            @endcan
                            @can('report_external_sale_management')
                                <li class="menu-item {{ Request::is('external-sales/report*') ? 'active' : '' }}">
                                    <a href="{{ route('external-sales.report') }}" class="menu-link">
                                        <i class='menu-icon bx bx-bar-chart-alt-2'></i>
                                        <div data-i18n="Support">Platform Report</div>
                                        @unless (systemControl()->isFeatureEnabledRaw('external_sales'))
                                            <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                        @endunless
                                    </a>
                                </li>
                            @endcan
                        @endif
                    @endcan

                    @can('product_management')
                        @if (systemControl()->featureEnabled('products'))
                            <li class="menu-item {{ Request::is('products*') ? 'active' : '' }}">
                                <a href="{{route('products')}}" class="menu-link">
                                    <i class='menu-icon bx bx-package'></i>
                                    <div data-i18n="Support">Products</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('products'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('review_management')
                        @if (systemControl()->featureEnabled('reviews'))
                            @can('view_review_management')
                                <li class="menu-item {{ Request::is('admin/reviews*') ? 'active' : '' }}">
                                    <a href="{{ route('admin.reviews.index') }}" class="menu-link">
                                        <i class='menu-icon bx bx-comment-dots'></i>
                                        <div data-i18n="Support">Reviews &amp; Comments</div>
                                        @unless (systemControl()->isFeatureEnabledRaw('reviews'))
                                            <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                        @endunless
                                    </a>
                                </li>
                            @endcan
                        @endif
                    @endcan

                    @can('category_management')
                        @if (systemControl()->featureEnabled('categories'))
                            <li class="menu-item {{ Request::is('categories*') ? 'active' : '' }}">
                                <a href="{{route('categories')}}" class="menu-link">
                                    <i class='menu-icon bx bxs-category'></i>
                                    <div data-i18n="Support">Categories</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('categories'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('product_list_management')
                        @if (systemControl()->featureEnabled('collections'))
                            <li class="menu-item {{ Request::is('collections*') ? 'active' : '' }}">
                                <a href="{{route('collections')}}" class="menu-link">
                                    <i class='menu-icon bx bx-collection'></i>
                                    <div data-i18n="Support">Collections</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('collections'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('variation_management')
                        @if (systemControl()->featureEnabled('variations'))
                            <li class="menu-item {{ Request::is('variations*') ? 'active' : '' }}">
                                <a href="{{route('variations')}}" class="menu-link">
                                    <i class='menu-icon bx bxs-diamond'></i>
                                    <div data-i18n="Support">Variations</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('variations'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('customer_management')
                        @if (systemControl()->featureEnabled('customers'))
                            <li class="menu-item {{ Request::is('customers*') ? 'active' : '' }}">
                                <a href="{{route('customers')}}" class="menu-link">
                                    <i class='menu-icon bx bx-user-circle'></i>
                                    <div data-i18n="Support">Customers</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('customers'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('finance_management')
                        @if (systemControl()->featureEnabled('finance'))
                            <li class="menu-header small text-uppercase">
                                <span class="menu-header-text">FINANCE</span>
                            </li>

                            @can('view_finance_management')
                                <li class="menu-item {{ request()->routeIs('finance.index') ? 'active' : '' }}">
                                    <a href="{{ route('finance.index') }}" class="menu-link">
                                        <i class='menu-icon bx bx-wallet'></i>
                                        <div data-i18n="Support">Spend &amp; Income</div>
                                        @unless (systemControl()->isFeatureEnabledRaw('finance'))
                                            <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                        @endunless
                                    </a>
                                </li>
                                <li class="menu-item {{ request()->routeIs('finance.invoices') ? 'active' : '' }}">
                                    <a href="{{ route('finance.invoices') }}" class="menu-link"><i class="menu-icon bx bx-receipt"></i><div>Invoices &amp; Receipts</div></a>
                                </li>
                            @endcan
                        @endif
                    @endcan

                    <li class="menu-header small text-uppercase">
                        <span class="menu-header-text">STORE &amp; MANAGEMENT</span>
                    </li>

                    @can('configuration_management')
                        @if (systemControl()->featureEnabled('configurations'))
                            <li class="menu-item {{ Request::is('configurations*') ? 'active' : '' }}">
                                <a href="{{route('configurations')}}" class="menu-link">
                                    <i class='menu-icon bx bxs-cog'></i>
                                    <div data-i18n="Support">Configurations</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('configurations'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('sales_platform_management')
                        @if (systemControl()->featureEnabled('external_sales'))
                            @can('view_sales_platform_management')
                                <li class="menu-item {{ Request::is('sales-platforms*') ? 'active' : '' }}">
                                    <a href="{{ route('sales-platforms.index') }}" class="menu-link">
                                        <i class='menu-icon bx bx-store-alt'></i>
                                        <div data-i18n="Support">Sales Platforms</div>
                                        @unless (systemControl()->isFeatureEnabledRaw('external_sales'))
                                            <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                        @endunless
                                    </a>
                                </li>
                            @endcan
                        @endif
                    @endcan

                    @can('storefront_promo_management')
                        @if (systemControl()->featureEnabled('storefront_promos'))
                            @can('view_storefront_promo_management')
                                <li class="menu-item {{ Request::is('storefront-promos*') ? 'active' : '' }}">
                                    <a href="{{ route('storefront-promos.index') }}" class="menu-link">
                                        <i class='menu-icon bx bx-images'></i>
                                        <div data-i18n="Support">Storefront Promos</div>
                                        @unless (systemControl()->isFeatureEnabledRaw('storefront_promos'))
                                            <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                        @endunless
                                    </a>
                                </li>
                            @endcan
                        @endif
                    @endcan

                    @can('courier_management')
                        @if (systemControl()->featureEnabled('couriers'))
                            @can('view_courier_management')
                                <li class="menu-item {{ Request::is('couriers*') ? 'active' : '' }}">
                                    <a href="{{ route('couriers.index') }}" class="menu-link">
                                        <i class='menu-icon bx bxs-truck'></i>
                                        <div data-i18n="Support">Courier Services</div>
                                        @unless (systemControl()->isFeatureEnabledRaw('couriers'))
                                            <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                        @endunless
                                    </a>
                                </li>
                            @endcan
                        @endif
                    @endcan


                    <li class="menu-header small text-uppercase">
                        <span class="menu-header-text">SYSTEM</span>
                    </li>

                    @can('user_management')
                        @if (systemControl()->featureEnabled('users'))
                            <li class="menu-item {{ Request::is('users*') ? 'active' : '' }}">
                                <a href="/users" class="menu-link">
                                    <i class='menu-icon bx bxs-group'></i>
                                    <div data-i18n="Support">Users</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('users'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('notification_management')
                        @if (systemControl()->featureEnabled('notifications'))
                            <li class="menu-item {{ Request::is('notifications*') ? 'active' : '' }}">
                                <a href="/notifications" class="menu-link">
                                    <i class='menu-icon bx bxs-bell'></i>
                                    <div data-i18n="Support">Notifications</div>
                                    @if (count($unreadCount) > 0)
                                        <div class="badge bg-danger rounded-pill ms-auto">{{ count($unreadCount) }}</div>
                                    @elseif (! systemControl()->isFeatureEnabledRaw('notifications'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endif
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('role_management')
                        @if (systemControl()->featureEnabled('roles'))
                            <li class="menu-item {{ Request::is('roles*') ? 'active' : '' }}">
                                <a href="/roles" class="menu-link">
                                    <i class='menu-icon bx bx-shield-quarter'></i>
                                    <div data-i18n="Support">Roles & Permissions</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('roles'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('activity_management')
                        @if (systemControl()->featureEnabled('activity_logs'))
                            <li class="menu-item {{ Request::is('activity-log*') ? 'active' : '' }}">
                                <a href="/activity-log" class="menu-link">
                                    <i class='menu-icon bx bx-history'></i>
                                    <div data-i18n="Support">Activity Log</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('activity_logs'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('mcp_management')
                        @if (systemControl()->featureEnabled('mcp'))
                            <li class="menu-item {{ Request::is('mcp-settings*') ? 'active' : '' }}">
                                <a href="{{ route('mcp.index') }}" class="menu-link">
                                    <i class='menu-icon bx bx-bot'></i>
                                    <div data-i18n="Support">AI / MCP Access</div>
                                    @unless (systemControl()->isFeatureEnabledRaw('mcp'))
                                        <span class="ad-sidebar-off-pill ms-auto">Off</span>
                                    @endunless
                                </a>
                            </li>
                        @endif
                    @endcan

                    @can('superadmin_management')
                        <li class="menu-header small text-uppercase">
                            <span class="menu-header-text">PLATFORM CONTROL</span>
                        </li>

                        <li class="menu-item {{ Request::is('superadmin*') ? 'active' : '' }}">
                            <a href="{{ route('superadmin.index') }}" class="menu-link">
                                <i class='menu-icon bx bx-shield-alt-2'></i>
                                <div data-i18n="Support">Plan &amp; System Control</div>
                            </a>
                        </li>
                    @endcan

                </ul>

                <div class="ad-sidebar-user">
                    <a href="{{ route('profile.edit') }}" class="ad-sidebar-user-card" title="My Profile">
                        <div class="ad-sidebar-user-avatar" aria-hidden="true">
                            <span>{{ mb_strtoupper(mb_substr(Auth::User()->name, 0, 1)) }}</span>
                        </div>
                        <div class="ad-sidebar-user-info">
                            <span class="ad-sidebar-user-name">{{ Auth::User()->name }}</span>
                            <span class="ad-sidebar-user-role">{{ Auth::User()->getRoleNames()->first() ?? 'Administrator' }}</span>
                        </div>
                    </a>
                    <div class="ad-sidebar-user-actions">
                        @can('setting_management')
                            <a href="{{ url('/settings') }}" class="ad-sidebar-action-btn {{ Request::is('settings*') ? 'is-active' : '' }}" title="Settings">
                                <i class="bx bx-slider-alt"></i>
                                <span>Settings</span>
                            </a>
                        @else
                            <a href="{{ route('profile.edit') }}" class="ad-sidebar-action-btn {{ Request::is('profile*') ? 'is-active' : '' }}" title="Profile Settings">
                                <i class="bx bx-slider-alt"></i>
                                <span>Settings</span>
                            </a>
                        @endcan
                        <form method="POST" action="{{ route('logout') }}" class="d-inline m-0 p-0 flex-grow-1">
                            @csrf
                            <button type="submit" class="ad-sidebar-action-btn is-logout w-100" title="Log Out">
                                <i class="bx bx-log-out"></i>
                                <span>Log out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>
            <!-- / Menu -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->

                <nav class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme"
                    id="layout-navbar">
                    <div class="container-fluid">
                        <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
                            <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
                                <i class="bx bx-menu bx-sm"></i>
                            </a>
                        </div>

                        <div class="navbar-nav-right d-flex align-items-center justify-content-between w-100" id="navbar-collapse">
                            @if (Request::is('dashboard*'))
                                <div class="ad-nav-search-wrap" data-search-url="{{ route('dashboard.search') }}">
                                    <div class="ad-nav-search d-flex align-items-center">
                                        <i class="bx bx-search" aria-hidden="true"></i>
                                        <input type="search" id="adGlobalSearchInput" placeholder="Search orders, invoices, receipts, products?" aria-label="Search dashboard" autocomplete="off" />
                                        <button type="button" id="adGlobalSearchClear" class="ad-nav-search-clear" aria-label="Clear search" hidden>
                                            <i class="bx bx-x" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    <div id="adGlobalSearchDropdown" class="ad-search-dropdown" role="listbox" hidden></div>
                                </div>
                            @else
                                <a href="/dashboard" class="ad-mob-nav-brand d-inline-flex d-md-none">
                                    <img src="{{ brand()->logoUrl() }}" alt="{{ brand()->siteName() }}">
                                    <span>{{ brand()->siteName() }}</span>
                                </a>
                            @endif

                            <ul class="navbar-nav flex-row align-items-center ms-auto">
                                <li class="nav-item me-3 d-none d-sm-block">
                                    <a class="ad-top-store-btn" href="{{ url('/') }}" target="_blank" rel="noopener">
                                        <i class="bx bx-link-external me-1"></i>
                                        <span>View store</span>
                                    </a>
                                </li>

                                <!-- Notification -->
                                @can('notification_management')
                                    <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-1 me-xl-0">
                                        <a class="nav-link dropdown-toggle hide-arrow ad-nav-icon-btn" href="javascript:void(0);"
                                            data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="Notifications" aria-label="Notifications">
                                            <i class="bx bx-bell fs-5"></i>
                                            @if (count($unreadCount) > 0)
                                                <span class="ad-nav-badge-dot"></span>
                                            @endif
                                        </a>
                                        <div class="dropdown-menu dropdown-menu-end ad-notif-dropdown">
                                            <div class="ad-notif-head">
                                                <div class="ad-notif-head-title">
                                                    <span>Notifications</span>
                                                    @if (count($unreadCount) > 0)
                                                        <span class="ad-notif-pill">{{ count($unreadCount) }} new</span>
                                                    @endif
                                                </div>
                                                @if (count($unreadCount) > 0)
                                                    <form action="{{ route('notifications.readAll') }}" method="POST" class="m-0">
                                                        @csrf
                                                        <button type="submit" class="ad-notif-mark-all" title="Mark all as read">
                                                            <i class="bx bx-check-double" aria-hidden="true"></i>
                                                            <span>Mark all read</span>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>

                                            <div class="ad-notif-list">
                                                @forelse ($notifications as $notification)
                                                    @php
                                                        $senderName = $notification->data['sender']['name'] ?? 'System';
                                                        $senderInitial = mb_strtoupper(mb_substr(trim((string) $senderName), 0, 1)) ?: 'S';
                                                        $notifCat = $notification->data['category'] ?? 'general';
                                                        $catIconMap = [
                                                            'promotion' => ['bx-purchase-tag-alt', 'is-promo'],
                                                            'announcement' => ['bx-bullhorn', 'is-announce'],
                                                            'order' => ['bx-shopping-bag', 'is-order'],
                                                            'system' => ['bx-shield-quarter', 'is-system'],
                                                        ];
                                                        $catVisual = $catIconMap[$notifCat] ?? null;
                                                    @endphp
                                                    <div class="ad-notif-item">
                                                        <div class="ad-notif-avatar {{ $catVisual ? $catVisual[1] : '' }}" aria-hidden="true">
                                                            @if ($catVisual)
                                                                <i class="bx {{ $catVisual[0] }}"></i>
                                                            @else
                                                                <span>{{ $senderInitial }}</span>
                                                            @endif
                                                        </div>
                                                        <div class="ad-notif-body">
                                                            <div class="ad-notif-item-top">
                                                                <span class="ad-notif-item-title">{{ $notification->data['title'] ?? 'Notification' }}</span>
                                                                <span class="ad-notif-unread-dot" title="Unread"></span>
                                                            </div>
                                                            <p class="ad-notif-item-msg">{{ \Illuminate\Support\Str::limit($notification->data['message'] ?? '', 95, '...') }}</p>
                                                            <div class="ad-notif-item-meta">
                                                                <span>{{ $senderName }} · {{ $notification->created_at->diffForHumans() }}</span>
                                                                <form action="{{ route('notifications.markAsRead', $notification->id) }}" method="POST" class="m-0">
                                                                    @csrf
                                                                    <button type="submit" class="ad-notif-item-read" title="Mark as read">
                                                                        <i class="bx bx-check"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @empty
                                                    <div class="ad-notif-empty">
                                                        <div class="ad-notif-empty-icon">
                                                            <i class="bx bx-bell-off" aria-hidden="true"></i>
                                                        </div>
                                                        <p class="ad-notif-empty-title">All caught up</p>
                                                        <p class="ad-notif-empty-sub">You have no unread notifications.</p>
                                                    </div>
                                                @endforelse
                                            </div>

                                            <div class="ad-notif-footer">
                                                <a href="{{ route('notifications.index') }}" class="ad-notif-footer-link">
                                                    <span>View all notifications</span>
                                                    <i class="bx bx-chevron-right" aria-hidden="true"></i>
                                                </a>
                                                @can('manual_notification_management')
                                                    <a href="{{ route('notifications.index', ['tab' => 'compose']) }}" class="ad-notif-footer-compose" title="Send notification">
                                                        <i class="bx bx-send" aria-hidden="true"></i>
                                                    </a>
                                                @endcan
                                            </div>
                                        </div>
                                    </li>
                                @endcan
                                <!--/ Notification -->

                                <!-- User dropdown removed from top navbar (managed via sidebar profile card) -->
                            </ul>

                        </div>
                    </div>
                </nav>

                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Content -->

                    <div class="flex-grow-1 d-flex flex-column w-100">
                        <main class="ad-main-wrap w-100">
                            {{ $slot }}
                        </main>
                    </div>
                    <!-- / Content -->

                    <!-- Footer -->
                    <footer class="content-footer footer bg-footer-theme">
                        <div
                            class="container-fluid d-flex flex-wrap justify-content-between py-2 flex-md-row flex-column">
                            <div class="mb-2 mb-md-0">
                                © {{ now()->year }} {{ brand()->siteName() }}. All rights reserved.
                            </div>
                            <div>
                                @include('layouts.partials.credit')
                            </div>
                        </div>
                    </footer>
                    <!-- / Footer -->

                    <div class="content-backdrop fade"></div>
                </div>
                <!-- Content wrapper -->
            </div>
            <!-- / Layout page -->
        </div>

        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>

        <!-- Drag Target Area To SlideIn Menu On Small Screens -->
        <div class="drag-target"></div>
    </div>
    <!-- / Layout wrapper -->

    <!-- Native App-Style Mobile Bottom Navigation Bar (< 768px only) -->
    <nav class="ad-mobile-bottom-nav d-md-none" aria-label="Mobile navigation">
        <a href="/dashboard" class="ad-mob-nav-item {{ Request::is('dashboard*') ? 'is-active' : '' }}" @if (Request::is('dashboard*')) aria-current="page" @endif>
            <i class="bx bx-grid-alt" aria-hidden="true"></i>
            <span>Home</span>
        </a>

        @if (auth()->user()?->can('order_management') && systemControl()->featureEnabled('orders'))
            <a href="{{ route('orders') }}" class="ad-mob-nav-item {{ Request::is('orders*') ? 'is-active' : '' }}" @if (Request::is('orders*')) aria-current="page" @endif>
                <i class="bx bx-shopping-bag" aria-hidden="true"></i>
                <span>Orders</span>
            </a>
        @endif

        @if (auth()->user()?->can('product_management') && systemControl()->featureEnabled('products'))
            <a href="{{ route('products') }}" class="ad-mob-nav-item {{ Request::is('products*') ? 'is-active' : '' }}" @if (Request::is('products*')) aria-current="page" @endif>
                <i class="bx bx-package" aria-hidden="true"></i>
                <span>Products</span>
            </a>
        @endif

        @if (auth()->user()?->can('view_finance_management') && systemControl()->featureEnabled('finance'))
            <a href="{{ route('finance.index') }}" class="ad-mob-nav-item {{ Request::is('finance*') ? 'is-active' : '' }}" @if (Request::is('finance*')) aria-current="page" @endif>
                <i class="bx bx-wallet" aria-hidden="true"></i>
                <span>Finance</span>
            </a>
        @elseif (auth()->user()?->can('customer_management') && systemControl()->featureEnabled('customers'))
            <a href="{{ route('customers') }}" class="ad-mob-nav-item {{ Request::is('customers*') ? 'is-active' : '' }}" @if (Request::is('customers*')) aria-current="page" @endif>
                <i class="bx bx-user-circle" aria-hidden="true"></i>
                <span>Customers</span>
            </a>
        @elseif (auth()->user()?->can('notification_management') && systemControl()->featureEnabled('notifications'))
            <a href="{{ route('notifications.index') }}" class="ad-mob-nav-item {{ Request::is('notifications*') ? 'is-active' : '' }}" @if (Request::is('notifications*')) aria-current="page" @endif>
                <i class="bx bx-bell" aria-hidden="true"></i>
                <span>Alerts</span>
            </a>
        @endif

        <a href="javascript:void(0);" class="ad-mob-nav-item layout-menu-toggle" role="button" aria-label="Open full menu">
            <i class="bx bx-menu" aria-hidden="true"></i>
            <span>Menu</span>
        </a>
    </nav>

    <!-- Core JS -->
    <script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/hammer/hammer.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/menu.js') }}"></script>

    <!-- Main JS: opens the sidebar on phones and tablets -->
    <script src="{{ asset('assets/js/main.js') }}"></script>

    @if (Request::is('dashboard*'))
        <script>
            (function () {
                const wrap = document.querySelector('.ad-nav-search-wrap');
                if (!wrap) return;
                const url = wrap.dataset.searchUrl;
                const input = document.getElementById('adGlobalSearchInput');
                const clearBtn = document.getElementById('adGlobalSearchClear');
                const dropdown = document.getElementById('adGlobalSearchDropdown');
                let timer = null;
                let controller = null;

                const escapeHtml = (str) => String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');

                function closeDropdown() {
                    dropdown.hidden = true;
                }

                function renderResults(data, q) {
                    if (!data.groups || data.groups.length === 0) {
                        dropdown.innerHTML = `<div class="ad-search-empty"><i class="bx bx-search"></i><span>No results found for "<strong>${escapeHtml(q)}</strong>"</span></div>`;
                        dropdown.hidden = false;
                        return;
                    }

                    let html = '';
                    data.groups.forEach((group) => {
                        html += `<div class="ad-search-group">`;
                        html += `<div class="ad-search-group-head"><span>${escapeHtml(group.label)}</span>`;
                        if (group.view_all) {
                            html += `<a href="${escapeHtml(group.view_all)}" class="ad-search-group-all">View all</a>`;
                        }
                        html += `</div>`;
                        group.items.forEach((item) => {
                            html += `<a href="${escapeHtml(item.url)}" class="ad-search-item" role="option">`;
                            html += `<span class="ad-search-item-icon"><i class="bx ${escapeHtml(item.icon)}"></i></span>`;
                            html += `<span class="ad-search-item-body"><span class="ad-search-item-title">${escapeHtml(item.title)}</span><span class="ad-search-item-sub">${escapeHtml(item.subtitle)}</span></span>`;
                            html += `<i class="bx bx-chevron-right ad-search-item-arrow"></i>`;
                            html += `</a>`;
                        });
                        html += `</div>`;
                    });

                    dropdown.innerHTML = html;
                    dropdown.hidden = false;
                }

                function runSearch() {
                    const q = input.value.trim();
                    clearBtn.hidden = q.length === 0;
                    if (q.length === 0) {
                        closeDropdown();
                        return;
                    }

                    if (controller) controller.abort();
                    controller = new AbortController();

                    dropdown.innerHTML = `<div class="ad-search-empty"><span>Searching…</span></div>`;
                    dropdown.hidden = false;

                    fetch(url + '?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: controller.signal,
                    })
                        .then((r) => r.ok ? r.json() : Promise.reject(r))
                        .then((data) => renderResults(data, q))
                        .catch((err) => {
                            if (err && err.name === 'AbortError') return;
                            dropdown.innerHTML = `<div class="ad-search-empty"><span>Could not complete search.</span></div>`;
                        });
                }

                input.addEventListener('input', () => {
                    clearTimeout(timer);
                    timer = setTimeout(runSearch, 200);
                });

                input.addEventListener('focus', () => {
                    if (input.value.trim().length > 0 && dropdown.innerHTML.trim() !== '') {
                        dropdown.hidden = false;
                    }
                });

                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        closeDropdown();
                        input.blur();
                    } else if (e.key === 'Enter') {
                        const firstLink = dropdown.querySelector('.ad-search-item');
                        if (firstLink) {
                            e.preventDefault();
                            window.location.href = firstLink.getAttribute('href');
                        }
                    }
                });

                clearBtn.addEventListener('click', () => {
                    input.value = '';
                    clearBtn.hidden = true;
                    closeDropdown();
                    input.focus();
                });

                document.addEventListener('click', (e) => {
                    if (!wrap.contains(e.target)) {
                        closeDropdown();
                    }
                });
            })();
        </script>
    @endif

    <!-- Page JS -->
    @stack('scripts')
</body>

</html>
@extends('layouts.home')

@section('content')
    @php
        $ordersUrl = route('my.orders', array_filter(['status' => $status, 'page' => $orders->currentPage() > 1 ? $orders->currentPage() : null]));
        $menu = [
            'dashboard' => ['Dashboard', 'fi-rs-settings-sliders', route('my.profile')],
            'orders' => ['Orders', 'fi-rs-shopping-bag', $ordersUrl],
            'address' => ['My Address', 'fi-rs-marker', route('my.profile', ['tab' => 'address'])],
            'details' => ['Account details', 'fi-rs-user', route('my.profile', ['tab' => 'details'])],
        ];
    @endphp

    <main class="main pages sf-account-page">
        @include('layouts.partials.page-crumbs', ['trail' => ['My Account' => null]])

        <div class="page-content pt-50 pb-80">
            <div class="container">
                <div class="row">
                    <div class="col-lg-10 m-auto">
                        <div class="row g-4">
                            <div class="col-md-3">
                                <div class="dashboard-menu">
                                    <nav aria-label="My account">
                                        <ul class="nav flex-column">
                                            @foreach ($menu as $key => [$label, $icon, $link])
                                                <li class="nav-item">
                                                    <a class="sf-account-tab {{ $tab === $key ? 'is-active' : '' }}" href="{{ $link }}" data-sf-tab="{{ $key }}" @if ($tab === $key) aria-current="page" @endif>
                                                        <i class="{{ $icon }} mr-10"></i>{{ $label }}
                                                    </a>
                                                </li>
                                            @endforeach
                                            <li class="nav-item">
                                                <form method="POST" action="{{ route('logout') }}">
                                                    @csrf
                                                    <button class="sf-account-tab" type="submit">
                                                        <i class="fi-rs-sign-out mr-10"></i>Logout
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </nav>
                                </div>
                            </div>

                            <div class="col-md-9">
                                <div class="tab-content account dashboard-content pl-md-4" id="sfAccountContent">
                                    <section class="sf-account-pane" data-sf-pane="dashboard" @if ($tab !== 'dashboard') hidden @endif>
                                        @include('account.dashboard')
                                    </section>
                                    <section class="sf-account-pane" data-sf-pane="orders" @if ($tab !== 'orders') hidden @endif>
                                        @include('account.orders')
                                    </section>
                                    <section class="sf-account-pane" data-sf-pane="address" @if ($tab !== 'address') hidden @endif>
                                        @include('account.address')
                                    </section>
                                    <section class="sf-account-pane" data-sf-pane="details" @if ($tab !== 'details') hidden @endif>
                                        @include('account.details')
                                    </section>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    @include('layouts.partials.address-script')

    <script>
        (function () {
            const panes = document.querySelectorAll('[data-sf-pane]');
            const tabs = document.querySelectorAll('.sf-account-tab[data-sf-tab]');
            const content = document.getElementById('sfAccountContent');
            const stacked = window.matchMedia('(max-width: 767.98px)');
            const fade = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 150;
            let timer;

            const showContent = function () {
                if (stacked.matches && content) {
                    const navHeight = document.getElementById('sfNav')?.offsetHeight ?? 70;
                    window.scrollTo({ top: content.getBoundingClientRect().top + window.scrollY - navHeight - 12, behavior: 'instant' });
                }
            };

            const open = function (name, scroll) {
                tabs.forEach(function (tab) {
                    const active = tab.dataset.sfTab === name;
                    tab.classList.toggle('is-active', active);
                    active ? tab.setAttribute('aria-current', 'page') : tab.removeAttribute('aria-current');
                });

                const current = document.querySelector('[data-sf-pane]:not([hidden])');
                const next = document.querySelector('[data-sf-pane="' + name + '"]');
                if (!next || current === next) {
                    if (scroll) showContent();
                    return;
                }

                clearTimeout(timer);
                current?.classList.add('is-fading');
                timer = setTimeout(function () {
                    panes.forEach(function (pane) {
                        pane.hidden = pane !== next;
                        pane.classList.add('is-fading');
                    });
                    next.getBoundingClientRect();
                    next.classList.remove('is-fading');
                    if (scroll) showContent();
                }, fade);
            };

            document.querySelectorAll('a[data-sf-tab]').forEach(function (link) {
                link.addEventListener('click', function (event) {
                    if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
                    event.preventDefault();
                    history.pushState({}, '', link.href);
                    open(link.dataset.sfTab, true);
                });
            });

            window.addEventListener('popstate', function () {
                const params = new URLSearchParams(location.search);
                const name = location.pathname.endsWith('/my-orders') ? 'orders' : (params.get('tab') || 'dashboard');
                open(document.querySelector('[data-sf-pane="' + name + '"]') ? name : 'dashboard', false);
            });

            if (location.search) showContent();

            document.querySelectorAll('[data-sf-order-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const details = document.getElementById(button.getAttribute('aria-controls'));
                    if (!details) return;
                    details.hidden = !details.hidden;
                    button.setAttribute('aria-expanded', String(!details.hidden));
                    button.textContent = details.hidden ? 'View' : 'Hide';
                });
            });

            const addressView = document.getElementById('sfAddressView');
            const addressForm = document.getElementById('sfAddressForm');
            document.getElementById('sfAddressEdit')?.addEventListener('click', function () {
                addressView.hidden = true;
                addressForm.hidden = false;
                addressForm.querySelector('input')?.focus();
            });
            document.getElementById('sfAddressCancel')?.addEventListener('click', function () {
                addressForm.reset();
                document.getElementById('country')?.dispatchEvent(new Event('change'));
                addressForm.hidden = true;
                addressView.hidden = false;
            });

            const photo = document.getElementById('profile_picture');
            document.getElementById('sfPhotoButton')?.addEventListener('click', function () {
                photo?.click();
            });
            photo?.addEventListener('change', function () {
                if (photo.files.length) photo.form.submit();
            });
        })();
    </script>
@endsection

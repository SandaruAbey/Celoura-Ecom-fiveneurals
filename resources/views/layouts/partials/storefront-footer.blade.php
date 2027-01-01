@php
    $isStaff = auth()->check() && ! auth()->user()->hasRole('user');
    $logoSrc = brand()->storefrontLogoUrl();
    $supportEmail = $config?->support_email ?: 'celoura.rc@gmail.com';
    $phoneHref = $config?->support_phone ? 'tel:' . preg_replace('/[^0-9+]/', '', $config->support_phone) : null;
@endphp

<footer class="footer-area ft-bg no-print">
    <div class="footer-widget">
        <div class="container">
            <div class="row footer-widget-wrapper pt-80 pb-40 g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="footer-widget-box about-us">
                        <a href="{{ url('/') }}" class="footer-logo celoura-brand-link mb-3">
                            <img src="{{ $logoSrc }}" alt="CelouraOnline — Beauty, Style, Everyday Luxury" class="celoura-brand-logo" />
                        </a>
                        <p class="mb-3">
                            CelouraOnline is your destination for curated gift boxes, fancy items, women's jewelry, handbags, and everyday luxury — crafted so you deserve to shine.
                        </p>
                        <ul class="footer-contact">
                            @if ($config?->support_phone)
                                <li><a href="{{ $phoneHref }}"><i class="fa-solid fa-phone"></i>{{ $config->support_phone }}</a></li>
                            @endif
                            @if ($config?->address)
                                <li><i class="fa-solid fa-location-dot"></i>{{ $config->address }}</li>
                            @endif
                            <li><a href="mailto:{{ $supportEmail }}"><i class="fa-regular fa-envelope"></i>{{ $supportEmail }}</a></li>
                        </ul>
                    </div>
                </div>

                <div class="col-md-6 col-lg-2">
                    <div class="footer-widget-box list">
                        <h4 class="footer-widget-title">Quick Links</h4>
                        <ul class="footer-list">
                            <li><a href="{{ url('/') }}">Home</a></li>
                            <li><a href="{{ route('search') }}">Shop All</a></li>
                            <li><a href="{{ route('categories.frontend') }}">All Categories</a></li>
                            <li><a href="{{ route('about') }}">About CelouraOnline</a></li>
                            <li><a href="{{ route('contact') }}">Contact Us</a></li>
                        </ul>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="footer-widget-box list">
                        <h4 class="footer-widget-title">Browse Categories</h4>
                        <ul class="footer-list">
                            @foreach ($navCategories->take(7) as $fCat)
                                <li>
                                    <a href="{{ route('category.filter', $fCat->slug) }}">
                                        {{ $fCat->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="footer-widget-box list">
                        <h4 class="footer-widget-title">Customer Care</h4>
                        <ul class="footer-list">
                            @unless ($isStaff)
                                <li><a href="{{ route('cart') }}">Cart</a></li>
                            @endunless
                            <li><a href="{{ $isStaff ? route('orders') : (auth()->check() ? route('my.orders') : route('login')) }}">{{ $isStaff ? 'Manage Orders' : 'Track My Order' }}</a></li>
                            <li><a href="{{ $isStaff ? route('dashboard') : (auth()->check() ? route('my.profile') : route('login')) }}">{{ $isStaff ? 'Admin Dashboard' : 'My Account' }}</a></li>
                            <li><a href="{{ route('search', ['deals' => 1]) }}">Hot Deals &amp; Offers</a></li>
                        </ul>
                        {{-- <div class="footer-payment mt-20">
                            <span class="d-block mb-2">We Accept:</span>
                            <img src="{{ asset('assets/gifoy/img/payment/visa.svg') }}" alt="Visa" loading="lazy">
                            <img src="{{ asset('assets/gifoy/img/payment/mastercard.svg') }}" alt="Mastercard" loading="lazy">
                            <img src="{{ asset('assets/gifoy/img/payment/amex.svg') }}" alt="Amex" loading="lazy">
                        </div> --}}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="copyright">
        <div class="container">
            <div class="copyright-wrap">
                <div class="row align-items-center">
                    <div class="col-12 col-lg-6">
                        <p class="copyright-text mb-0">
                            &copy; {{ date('Y') }} <a href="{{ url('/') }}">CelouraOnline</a>. All Rights Reserved.<br>
                            @include('layouts.partials.credit')
                        </p>
                    </div>
                    <div class="col-12 col-lg-6">
                        <div class="footer-social">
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
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>

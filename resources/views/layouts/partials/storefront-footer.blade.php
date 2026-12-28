@php
    $socialLinks = array_filter([
        'facebook' => ['url' => $config?->facebook_url, 'label' => 'Facebook', 'icon' => 'assets/nest/imgs/theme/icons/icon-facebook-white.svg'],
        'twitter' => ['url' => $config?->twitter_url, 'label' => 'Twitter', 'icon' => 'assets/nest/imgs/theme/icons/icon-twitter-white.svg'],
        'instagram' => ['url' => $config?->instagram_url, 'label' => 'Instagram', 'icon' => 'assets/nest/imgs/theme/icons/icon-instagram-white.svg'],
        'youtube' => ['url' => $config?->youtube_url, 'label' => 'YouTube', 'icon' => 'assets/nest/imgs/theme/icons/icon-youtube-white.svg'],
    ], fn ($social) => ! empty($social['url']));
    $footerPhoneHref = $config?->support_phone ? 'tel:' . preg_replace('/[^0-9+]/', '', $config->support_phone) : null;
    $footerCategories = ($categories ?? \App\Models\Category::where('is_active', true)->take(6)->get())->take(6);
@endphp

<footer class="main no-print">
    @unless (View::hasSection('simple-footer'))
        <!-- Newsletter Banner -->
        <section class="newsletter mb-15">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="position-relative newsletter-inner">
                            <div class="newsletter-content">
                                <h2 class="mb-20">
                                    Stay home &amp; get your daily <br />
                                    needs from our shop
                                </h2>
                                <p class="mb-45">Start Your Daily Shopping with <span class="text-brand">Vendra</span></p>
                                <form class="form-subcriber d-flex" action="{{ route('subscribe') }}" method="POST">
                                    @csrf
                                    <input type="email" name="email" placeholder="Your email address" aria-label="Email address" required />
                                    <button class="btn" type="submit">Subscribe</button>
                                </form>
                            </div>
                            <img src="{{ asset('assets/nest/imgs/banner/banner-9.png') }}" alt="newsletter" loading="lazy" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Featured Value Strip -->
        <section class="featured section-padding">
            <div class="container">
                <div class="row g-3">
                    <div class="col-lg-1-5 col-md-4 col-12 col-sm-6">
                        <div class="banner-left-icon d-flex align-items-center">
                            <div class="banner-icon">
                                <img src="{{ asset('assets/nest/imgs/theme/icons/icon-1.svg') }}" alt="" />
                            </div>
                            <div class="banner-text">
                                <h3 class="icon-box-title">Best prices &amp; offers</h3>
                                <p>Great value every day</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-1-5 col-md-4 col-12 col-sm-6">
                        <div class="banner-left-icon d-flex align-items-center">
                            <div class="banner-icon">
                                <img src="{{ asset('assets/nest/imgs/theme/icons/icon-2.svg') }}" alt="" />
                            </div>
                            <div class="banner-text">
                                <h3 class="icon-box-title">Fast delivery</h3>
                                <p>Reliable shipping options</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-1-5 col-md-4 col-12 col-sm-6">
                        <div class="banner-left-icon d-flex align-items-center">
                            <div class="banner-icon">
                                <img src="{{ asset('assets/nest/imgs/theme/icons/icon-3.svg') }}" alt="" />
                            </div>
                            <div class="banner-text">
                                <h3 class="icon-box-title">Great daily deal</h3>
                                <p>Fresh offers &amp; savings</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-1-5 col-md-4 col-12 col-sm-6">
                        <div class="banner-left-icon d-flex align-items-center">
                            <div class="banner-icon">
                                <img src="{{ asset('assets/nest/imgs/theme/icons/icon-4.svg') }}" alt="" />
                            </div>
                            <div class="banner-text">
                                <h3 class="icon-box-title">Wide assortment</h3>
                                <p>Curated collections</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-1-5 col-md-4 col-12 col-sm-6">
                        <div class="banner-left-icon d-flex align-items-center">
                            <div class="banner-icon">
                                <img src="{{ asset('assets/nest/imgs/theme/icons/icon-5.svg') }}" alt="" />
                            </div>
                            <div class="banner-text">
                                <h3 class="icon-box-title">Secure payments</h3>
                                <p>Card, bank &amp; COD</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer Mid Columns -->
        <section class="section-padding footer-mid">
            <div class="container pt-15 pb-20">
                <div class="row gy-4">
                    <div class="col-lg-4 col-md-6">
                        <div class="widget-about font-md">
                            <div class="logo mb-25">
                                <a href="/" class="vendra-brand-link mb-15">
                                    <img class="vendra-brand-mark" src="{{ brand()->storefrontLogoUrl() }}" alt="Vendra" />
                                    <span class="vendra-brand-text-wrap">
                                        <span class="vendra-brand-name">Vendra</span>
                                        <span class="vendra-brand-tag">Smart Commerce</span>
                                    </span>
                                </a>
                                <p class="font-md text-heading mt-10">Quality products delivered directly to your doorstep with secure checkout and real-time order tracking.</p>
                            </div>
                            <ul class="contact-infor">
                                @if ($config?->support_phone)
                                    <li><img src="{{ asset('assets/nest/imgs/theme/icons/icon-contact.svg') }}" alt="" /><strong>Call Us: </strong><span>{{ $config->support_phone }}</span></li>
                                @endif
                                @if ($config?->support_email)
                                    <li><img src="{{ asset('assets/nest/imgs/theme/icons/icon-email-2.svg') }}" alt="" /><strong>Email: </strong><span>{{ $config->support_email }}</span></li>
                                @endif
                                <li><img src="{{ asset('assets/nest/imgs/theme/icons/icon-clock.svg') }}" alt="" /><strong>Hours: </strong><span>Always Open Online</span></li>
                            </ul>
                        </div>
                    </div>

                    <div class="footer-link-widget col-lg-2 col-md-3 col-6">
                        <h4 class="widget-title">Shop</h4>
                        <ul class="footer-list">
                            <li><a href="{{ route('about') }}">About Us</a></li>
                            <li><a href="{{ route('search') }}">All Products</a></li>
                            <li><a href="{{ route('categories.frontend') }}">Categories</a></li>
                            <li><a href="{{ route('cart') }}">View Cart</a></li>
                            <li><a href="{{ route('contact') }}">Contact Us</a></li>
                        </ul>
                    </div>

                    <div class="footer-link-widget col-lg-2 col-md-3 col-6">
                        <h4 class="widget-title">Account</h4>
                        <ul class="footer-list">
                            @auth
                                @if (auth()->user()->hasRole('user'))
                                    <li><a href="{{ route('my.profile') }}">My Account</a></li>
                                    <li><a href="{{ route('my.orders') }}">Track My Order</a></li>
                                @else
                                    <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
                                @endif
                            @else
                                <li><a href="{{ route('login') }}">Sign In</a></li>
                                <li><a href="{{ route('register') }}">Create Account</a></li>
                                <li><a href="{{ route('my.orders') }}">Track My Order</a></li>
                            @endauth
                        </ul>
                    </div>

                    <div class="footer-link-widget col-lg-2 col-md-6 col-6">
                        <h4 class="widget-title">Popular</h4>
                        <ul class="footer-list">
                            @foreach ($footerCategories as $cat)
                                <li><a href="{{ route('category.filter', $cat->slug) }}">{{ $cat->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="footer-link-widget col-lg-2 col-md-6 col-6">
                        <h4 class="widget-title">Payments</h4>
                        <p class="mb-15 font-sm">Secured Payment Gateways</p>
                        <img src="{{ asset('assets/nest/imgs/theme/payment-method.png') }}" alt="Secured payment methods" loading="lazy" />
                    </div>
                </div>
            </div>
        </section>
    @endunless

    <!-- Footer Bottom -->
    <div class="container pb-30">
        <div class="row align-items-center gy-3">
            <div class="col-12 mb-10">
                <div class="footer-bottom"></div>
            </div>
            <div class="col-xl-4 col-lg-6 col-md-6">
                <p class="font-sm mb-0">&copy; {{ date('Y') }}, <strong class="text-brand">Vendra</strong> — {{ brand()->siteName() }}<br />All rights reserved</p>
            </div>
            <div class="col-xl-4 col-lg-6 text-center d-none d-xl-block">
                @if ($footerPhoneHref)
                    <div class="hotline d-lg-inline-flex">
                        <img src="{{ asset('assets/nest/imgs/theme/icons/phone-call.svg') }}" alt="hotline" />
                        <p><a href="{{ $footerPhoneHref }}" class="text-brand">{{ $config->support_phone }}</a><span>Customer Support</span></p>
                    </div>
                @endif
            </div>
            <div class="col-xl-4 col-lg-6 col-md-6 text-md-end">
                @if ($socialLinks)
                    <div class="mobile-social-icon">
                        <h6>Follow Us</h6>
                        @foreach ($socialLinks as $social)
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}">
                                <img src="{{ asset($social['icon']) }}" alt="{{ $social['label'] }}" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</footer>

<button class="sf-to-top no-print" type="button" id="sfToTop" aria-label="Back to top">
    <i class="fi-rs-arrow-small-up"></i>
</button>

@extends('layouts.home')

@section('content')
    <main class="main pages">
        @include('layouts.partials.page-crumbs', ['trail' => ['About Us' => null]])

        <div class="page-content pt-50 pb-50">
            <div class="container">
                <div class="row">
                    <div class="col-xl-10 col-lg-12 m-auto">
                        <section class="row align-items-center mb-50 g-4">
                            <div class="col-lg-6">
                                <img src="{{ asset('assets/nest/imgs/page/about-1.png') }}" alt="{{ brand()->siteName() }}" class="border-radius-15 w-100" loading="lazy" />
                            </div>
                            <div class="col-lg-6">
                                <div class="pl-lg-4">
                                    <h1 class="mb-25">Welcome to {{ config('app.front_name') ?: brand()->siteName() }}</h1>
                                    <p class="mb-20">
                                        At Vendra, we connect you with carefully sourced, high-quality products delivered straight to your doorstep.
                                        Every item in our catalog is selected for freshness, authenticity, and everyday value.
                                    </p>
                                    <p class="mb-30">
                                        Whether you are stocking up on daily essentials or discovering something new, our platform makes browsing,
                                        ordering, and tracking your delivery effortless on any device.
                                    </p>
                                    <a href="{{ route('search') }}" class="btn">Explore Our Shop <i class="fi-rs-arrow-small-right ml-5"></i></a>
                                </div>
                            </div>
                        </section>

                        <section class="text-center mb-50">
                            <h2 class="title style-3 mb-40">What We Provide?</h2>
                            <div class="row g-4">
                                <div class="col-lg-4 col-md-6">
                                    <div class="featured-card h-100">
                                        <img src="{{ asset('assets/nest/imgs/theme/icons/icon-1.svg') }}" alt="" />
                                        <h4>Best Prices &amp; Offers</h4>
                                        <p>Transparent pricing, daily deals, and curated collections designed to give you the best value.</p>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-md-6">
                                    <div class="featured-card h-100">
                                        <img src="{{ asset('assets/nest/imgs/theme/icons/icon-2.svg') }}" alt="" />
                                        <h4>Reliable Delivery</h4>
                                        <p>Flexible delivery options with clear tracking from checkout all the way to your doorstep.</p>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-md-6">
                                    <div class="featured-card h-100">
                                        <img src="{{ asset('assets/nest/imgs/theme/icons/icon-5.svg') }}" alt="" />
                                        <h4>100% Satisfaction</h4>
                                        <p>Secure payment methods and dedicated customer support ready to help whenever you need us.</p>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection

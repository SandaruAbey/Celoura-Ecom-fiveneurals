@extends('layouts.home')

@section('seo_title', 'About Us | CelouraOnline — Gifts, Fancy Items & Women\'s Luxury')

@section('content')
    <main class="main pages">
        @include('layouts.partials.page-crumbs', ['title' => 'About Us', 'trail' => ['About Us' => null]])

        <div class="page-content py-5">
            <div class="container">
                <div class="col-xl-10 col-lg-12 mx-auto">
                    <section class="row align-items-center mb-5 g-4">
                        <div class="col-lg-6">
                            <img src="{{ asset('assets/gifoy/img/hero/slider-2.jpg') }}" alt="CelouraOnline Gift & Luxury Boutique" class="rounded-4 w-100 shadow-sm" style="max-height: 380px; object-fit: cover;" loading="lazy" />
                        </div>
                        <div class="col-lg-6">
                            <div class="ps-lg-3">
                                <span class="d-inline-block fw-semibold text-uppercase small mb-2" style="color: #F82BA9; letter-spacing: 0.14em;">Beauty &bull; Style &bull; Everyday Luxury</span>
                                <h2 class="h2 fw-bold mb-3" style="color: #160E4B;">Welcome to {{ config('app.front_name') ?: brand()->siteName() }}</h2>
                                <p class="mb-3">
                                    At CelouraOnline, we curate thoughtful gift boxes, fancy accessories, women's jewelry, handbags, and fragrances designed to make every occasion unforgettable.
                                </p>
                                <p class="mb-4">
                                    Whether you are surprising someone special or treating yourself to everyday luxury, every piece in our boutique is handpicked for quality, elegance, and presentation — wrapped with care and delivered across Sri Lanka.
                                </p>
                                <a href="{{ route('search') }}" class="theme-btn">
                                    Explore Our Boutique <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </section>

                    <section class="text-center pt-3 pb-2">
                        <h2 class="h3 fw-bold mb-4" style="color: #160E4B;">Why Shop With Us</h2>
                        <div class="row g-4">
                            <div class="col-lg-4 col-md-6">
                                <div class="celoura-feature-box h-100">
                                    <div class="celoura-feature-icon"><i class="fa-solid fa-gift"></i></div>
                                    <h4 class="h5 fw-semibold mb-2">Gift-Ready Presentation</h4>
                                    <p class="mb-0 text-muted small">Curated gift hampers, ribbons, and keepsake boxes crafted to delight from the moment they open it.</p>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6">
                                <div class="celoura-feature-box h-100">
                                    <div class="celoura-feature-icon"><i class="fa-solid fa-truck-fast"></i></div>
                                    <h4 class="h5 fw-semibold mb-2">Reliable Islandwide Delivery</h4>
                                    <p class="mb-0 text-muted small">Careful packaging and clear order tracking from checkout straight to your doorstep.</p>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6 mx-auto">
                                <div class="celoura-feature-box h-100">
                                    <div class="celoura-feature-icon"><i class="fa-solid fa-gem"></i></div>
                                    <h4 class="h5 fw-semibold mb-2">100% Quality &amp; Care</h4>
                                    <p class="mb-0 text-muted small">Flexible payment options (Card, Bank Transfer &amp; Cash on Delivery) backed by friendly support.</p>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </main>
@endsection

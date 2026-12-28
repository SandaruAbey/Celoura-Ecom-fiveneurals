@extends('layouts.home')

@section('seo_title', 'Contact Us | CelouraOnline — Customer Support')

@section('content')
    <main class="main pages">
        @include('layouts.partials.page-crumbs', ['title' => 'Contact Us', 'trail' => ['Contact Us' => null]])

        <div class="page-content py-5">
            <div class="container">
                <div class="col-xl-10 col-lg-12 mx-auto">
                    <div class="mb-4">
                        <span class="d-inline-block fw-semibold text-uppercase small mb-1" style="color: #F82BA9; letter-spacing: 0.14em;">How can we help you?</span>
                        <h2 class="h2 fw-bold mb-2" style="color: #160E4B;">Contact CelouraOnline</h2>
                        <p class="text-muted mb-0">Questions about a custom gift box, delivery, or an order? Reach our friendly team through any channel below.</p>
                    </div>

                    <div class="row g-4 mt-1">
                        @if ($config?->support_phone)
                            <div class="col-lg-4 col-md-6">
                                <div class="celoura-feature-box text-start h-100">
                                    <div class="celoura-feature-icon mx-0"><i class="fa-solid fa-phone-volume"></i></div>
                                    <h4 class="h5 fw-semibold mb-2">Call Us</h4>
                                    <p class="text-muted small mb-2">Speak directly with our customer care team.</p>
                                    <a class="fw-semibold text-decoration-none" style="color: #F82BA9;" href="tel:{{ preg_replace('/[^0-9+]/', '', $config->support_phone) }}">{{ $config->support_phone }}</a>
                                </div>
                            </div>
                        @endif

                        @if ($config?->support_email)
                            <div class="col-lg-4 col-md-6">
                                <div class="celoura-feature-box text-start h-100">
                                    <div class="celoura-feature-icon mx-0"><i class="fa-regular fa-envelope"></i></div>
                                    <h4 class="h5 fw-semibold mb-2">Email Support</h4>
                                    <p class="text-muted small mb-2">Send us a message anytime and we'll reply promptly.</p>
                                    <a class="fw-semibold text-decoration-none" style="color: #F82BA9;" href="mailto:{{ $config->support_email }}">{{ $config->support_email }}</a>
                                </div>
                            </div>
                        @endif

                        @if ($config?->whatsapp_number)
                            <div class="col-lg-4 col-md-6">
                                <div class="celoura-feature-box text-start h-100">
                                    <div class="celoura-feature-icon mx-0"><i class="fa-brands fa-whatsapp"></i></div>
                                    <h4 class="h5 fw-semibold mb-2">WhatsApp Chat</h4>
                                    <p class="text-muted small mb-2">Quick gift assistance directly on WhatsApp.</p>
                                    <a class="fw-semibold text-decoration-none" style="color: #F82BA9;" href="https://wa.me/{{ $config->whatsapp_number }}" target="_blank" rel="noopener noreferrer">Chat with us &rarr;</a>
                                </div>
                            </div>
                        @endif

                        <div class="col-lg-4 col-md-6">
                            <div class="celoura-feature-box text-start h-100">
                                <div class="celoura-feature-icon mx-0"><i class="fa-solid fa-store"></i></div>
                                <h4 class="h5 fw-semibold mb-2">Online Boutique</h4>
                                <p class="text-muted small mb-0">{{ $config?->address ?: 'Online Storefront — Open 24/7 with Islandwide Delivery' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection

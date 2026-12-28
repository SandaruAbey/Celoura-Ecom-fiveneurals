@extends('layouts.home')

@section('content')
    <main class="main pages">
        @include('layouts.partials.page-crumbs', ['trail' => ['Contact Us' => null]])

        <div class="page-content pt-50 pb-50">
            <div class="container">
                <div class="row">
                    <div class="col-xl-10 col-lg-12 m-auto">
                        <section class="mb-50">
                            <h4 class="text-brand mb-10">How can we help you?</h4>
                            <h1 class="mb-20">Contact Vendra</h1>
                            <p class="mb-40 text-muted">Questions about an order, delivery, or a product? Reach our support team using any of the options below.</p>

                            <div class="row g-4">
                                @if ($config?->support_phone)
                                    <div class="col-lg-4 col-md-6">
                                        <div class="featured-card text-start h-100">
                                            <img src="{{ asset('assets/nest/imgs/theme/icons/icon-contact.svg') }}" alt="" style="width: 36px;" class="mb-15" />
                                            <h4 class="mb-10">Call Us</h4>
                                            <p class="mb-10">Speak directly with our support team.</p>
                                            <a class="text-brand fw-700" href="tel:{{ preg_replace('/[^0-9+]/', '', $config->support_phone) }}">{{ $config->support_phone }}</a>
                                        </div>
                                    </div>
                                @endif

                                @if ($config?->support_email)
                                    <div class="col-lg-4 col-md-6">
                                        <div class="featured-card text-start h-100">
                                            <img src="{{ asset('assets/nest/imgs/theme/icons/icon-email-2.svg') }}" alt="" style="width: 36px;" class="mb-15" />
                                            <h4 class="mb-10">Email Support</h4>
                                            <p class="mb-10">Send us an email and we will respond promptly.</p>
                                            <a class="text-brand fw-700" href="mailto:{{ $config->support_email }}">{{ $config->support_email }}</a>
                                        </div>
                                    </div>
                                @endif

                                @if ($config?->whatsapp_number)
                                    <div class="col-lg-4 col-md-6">
                                        <div class="featured-card text-start h-100">
                                            <img src="{{ asset('assets/nest/imgs/theme/icons/icon-headphone.svg') }}" alt="" style="width: 36px;" class="mb-15" />
                                            <h4 class="mb-10">WhatsApp</h4>
                                            <p class="mb-10">Quick assistance directly on WhatsApp.</p>
                                            <a class="text-brand fw-700" href="https://wa.me/{{ $config->whatsapp_number }}" target="_blank" rel="noopener noreferrer">Chat with us</a>
                                        </div>
                                    </div>
                                @endif

                                <div class="col-lg-4 col-md-6">
                                    <div class="featured-card text-start h-100">
                                        <img src="{{ asset('assets/nest/imgs/theme/icons/icon-location.svg') }}" alt="" style="width: 36px;" class="mb-15" />
                                        <h4 class="mb-10">Store Location</h4>
                                        <p class="mb-0">Online Storefront — Open 24/7 for Orders</p>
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

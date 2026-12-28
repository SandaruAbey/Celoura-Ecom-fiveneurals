@extends('layouts.home')

@section('content')
    @php
        $logoSrc = is_file(public_path('assets/img/branding/logo.png'))
            ? asset('assets/img/branding/logo.png') . '?v=' . filemtime(public_path('assets/img/branding/logo.png'))
            : brand()->logoUrl();
    @endphp

    <main class="main">
        @include('layouts.partials.page-crumbs', ['title' => 'Register', 'trail' => ['Register' => null]])

        <section class="login-area py-5">
            <div class="container">
                <div class="col-md-7 col-lg-5 mx-auto">
                    <div class="login-form celoura-auth-card">
                        <div class="login-header text-center mb-4">
                            <img src="{{ $logoSrc }}" alt="CelouraOnline" style="height: 82px; width: auto; margin: 0 auto 12px; display: block;">
                            <h2 class="h4 fw-bold mb-1" style="color: #160E4B;">Create Account</h2>
                            <p class="text-muted small mb-0">Join CelouraOnline for curated gifts &amp; everyday luxury</p>
                        </div>

                        @if (session('url.intended') === route('cart.checkout'))
                            <div class="alert alert-info py-2 small">Create an account to check out. Your cart is saved.</div>
                        @endif

                        <form method="POST" action="{{ route('register') }}">
                            @csrf
                            <div class="form-group mb-3">
                                <label class="form-label fw-semibold" for="name">Full Name</label>
                                <input class="form-control @error('name') is-invalid @enderror" type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Your Name" autocomplete="name" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-group mb-3">
                                <label class="form-label fw-semibold" for="email">Email Address</label>
                                <input class="form-control @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Your Email" autocomplete="email" autocapitalize="none" spellcheck="false" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-group mb-3">
                                <x-password-input name="password" label="Password" auto="new-password" label-class="form-label fw-semibold" placeholder="Create Password" />
                            </div>

                            <div class="form-group mb-3">
                                <x-password-input name="password_confirmation" label="Confirm Password" auto="new-password" label-class="form-label fw-semibold" placeholder="Confirm Password" />
                            </div>

                            @include('auth.partials.recaptcha')

                            <button type="submit" class="theme-btn w-100 justify-content-center mt-2">
                                <i class="fa-regular fa-paper-plane"></i> Register
                            </button>
                        </form>

                        @if ($setting?->google_signin_enable == 1)
                            <div class="mt-3">
                                @include('auth.partials.google-button')
                            </div>
                        @endif

                        <div class="login-footer text-center mt-4 pt-3 border-top">
                            <p class="mb-0 small text-muted">
                                Already have an account?
                                <a href="{{ route('login') }}" class="fw-bold" style="color: var(--theme-color);">Login.</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('auth.partials.submit-once')
@endsection

@extends('layouts.home')

@section('content')
    @php
        $logoSrc = is_file(public_path('assets/img/branding/logo.png'))
            ? asset('assets/img/branding/logo.png') . '?v=' . filemtime(public_path('assets/img/branding/logo.png'))
            : brand()->logoUrl();
    @endphp

    <main class="main">
        @include('layouts.partials.page-crumbs', ['title' => 'Login', 'trail' => ['Login' => null]])

        <section class="login-area py-5">
            <div class="container">
                <div class="col-md-7 col-lg-5 mx-auto">
                    <div class="login-form celoura-auth-card">
                        <div class="login-header text-center mb-4">
                            <img src="{{ $logoSrc }}" alt="CelouraOnline" style="height: 82px; width: auto; margin: 0 auto 12px; display: block;">
                            <h2 class="h4 fw-bold mb-1" style="color: #160E4B;">Welcome Back</h2>
                            <p class="text-muted small mb-0">Login with your CelouraOnline account</p>
                        </div>

                        @if (session('url.intended') === route('cart.checkout'))
                            <div class="alert alert-info py-2 small">Log in or create an account to check out. Your cart is saved.</div>
                        @endif
                        @if (session('unverified_email'))
                            <div class="alert alert-danger py-2 small">
                                Your email address is not verified yet.
                                <a href="{{ url('/send-verify-email/' . session('unverified_email')) }}" class="fw-bold text-decoration-underline">Send a new verification link</a>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}">
                            @csrf
                            <div class="form-group mb-3">
                                <label class="form-label fw-semibold" for="email">Email Address</label>
                                <input class="form-control @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Your Email" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-group mb-3">
                                <x-password-input name="password" label="Password" auto="current-password" label-class="form-label fw-semibold" placeholder="Your Password" />
                            </div>

                            @include('auth.partials.recaptcha')

                            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                                <div class="form-check m-0">
                                    <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                                    <label class="form-check-label small" for="remember">Remember Me</label>
                                </div>
                                @if (Route::has('password.request') && $setting?->forgot_password_enable == 1)
                                    <a class="small fw-semibold" style="color: var(--theme-color);" href="{{ route('password.request') }}">Forgot Password?</a>
                                @endif
                            </div>

                            <button type="submit" class="theme-btn w-100 justify-content-center">
                                <i class="fa-solid fa-right-to-bracket"></i> Login
                            </button>
                        </form>

                        @if ($setting?->google_signin_enable == 1)
                            <div class="mt-3">
                                @include('auth.partials.google-button')
                            </div>
                        @endif

                        @if ($setting?->self_registration_enable == 1)
                            <div class="login-footer text-center mt-4 pt-3 border-top">
                                <p class="mb-0 small text-muted">
                                    Don't have an account?
                                    <a href="{{ route('register') }}" class="fw-bold" style="color: var(--theme-color);">Register.</a>
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('auth.partials.submit-once')
@endsection

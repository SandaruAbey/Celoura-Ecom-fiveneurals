@extends('layouts.home')

@section('content')
    @php
        $logoSrc = is_file(public_path('assets/img/branding/logo.png'))
            ? asset('assets/img/branding/logo.png') . '?v=' . filemtime(public_path('assets/img/branding/logo.png'))
            : brand()->logoUrl();
    @endphp

    <main class="main">
        @include('layouts.partials.page-crumbs', ['title' => 'Forgot Password', 'trail' => ['Forgot Password' => null]])

        <section class="login-area py-5">
            <div class="container">
                <div class="col-md-7 col-lg-5 mx-auto">
                    <div class="login-form celoura-auth-card">
                        <div class="login-header text-center mb-4">
                            <img src="{{ $logoSrc }}" alt="CelouraOnline" style="height: 82px; width: auto; margin: 0 auto 12px; display: block;">
                            <h2 class="h4 fw-bold mb-1" style="color: #160E4B;">Forgot Password?</h2>
                            <p class="text-muted small mb-0">Enter your email address and we will send you a password reset link.</p>
                        </div>


                        <form method="POST" action="{{ route('password.email') }}">
                            @csrf
                            <div class="form-group mb-3">
                                <label class="form-label fw-semibold" for="email">Email Address</label>
                                <input class="form-control @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Your Email" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <button type="submit" class="theme-btn w-100 justify-content-center mt-2">
                                <i class="fa-regular fa-paper-plane"></i> Send Reset Link
                            </button>
                        </form>

                        <div class="login-footer text-center mt-4 pt-3 border-top">
                            <a href="{{ route('login') }}" class="small fw-bold" style="color: var(--theme-color);">
                                <i class="fa-solid fa-arrow-left me-1"></i>Back to Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('auth.partials.submit-once')
@endsection

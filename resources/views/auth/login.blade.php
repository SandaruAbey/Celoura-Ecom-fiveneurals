@extends('layouts.home')

@section('simple-footer', '1')

@section('content')
    <main class="main pages sf-auth-page">
        @include('layouts.partials.page-crumbs', ['trail' => ['Log in' => null]])

        <div class="page-content pt-60 pb-80">
            <div class="container">
                <div class="row">
                    <div class="col-xl-8 col-lg-10 col-md-12 m-auto">
                        <div class="row g-4 align-items-center">
                            <div class="col-lg-6 pr-30 d-none d-lg-block">
                                <img class="border-radius-15 w-100" src="{{ asset('assets/nest/imgs/page/login-1.png') }}" alt="Sign in to Vendra" />
                            </div>
                            <div class="col-lg-6 col-md-8 mx-auto">
                                <div class="login_wrap widget-taber-content background-white p-30">
                                    <div class="padding_eight_all bg-white">
                                        <div class="heading_s1 mb-25">
                                            <h1 class="mb-5">Log in</h1>
                                            <p class="mb-0">
                                                @if ($setting?->self_registration_enable == 1)
                                                    Don't have an account? <a href="{{ route('register') }}" class="text-brand fw-700">Create here</a>
                                                @else
                                                    Welcome back to Vendra.
                                                @endif
                                            </p>
                                        </div>

                                        @if (session('url.intended') === route('cart.checkout'))
                                            <p class="sf-auth-notice">Log in or create an account to check out. Your cart is saved.</p>
                                        @endif
                                        @if (session('status'))
                                            <p class="sf-auth-notice">{{ session('status') }}</p>
                                        @endif
                                        @if (session('unverified_email'))
                                            <p class="sf-auth-notice is-error">
                                                Your email address is not verified yet.
                                                <a href="{{ url('/send-verify-email/' . session('unverified_email')) }}" class="fw-700 text-decoration-underline">Send a new verification link</a>
                                            </p>
                                        @endif

                                        <form method="POST" action="{{ route('login') }}">
                                            @csrf
                                            <div class="sf-field mb-15">
                                                <label class="sf-label" for="email">Email</label>
                                                <input class="sf-input" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                                                @error('email')<p class="sf-field-error">{{ $message }}</p>@enderror
                                            </div>

                                            <div class="mb-15">
                                                <x-password-input name="password" label="Password" auto="current-password" label-class="sf-label" placeholder="" />
                                            </div>

                                            @include('auth.partials.recaptcha')

                                            <div class="d-flex justify-content-between align-items-center mb-25 flex-wrap gap-2">
                                                <label class="sf-check mb-0">
                                                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                                                    <span>Remember me</span>
                                                </label>
                                                @if (Route::has('password.request') && $setting?->forgot_password_enable == 1)
                                                    <a class="text-muted font-sm" href="{{ route('password.request') }}">Forgot password?</a>
                                                @endif
                                            </div>

                                            <div class="form-group">
                                                <button type="submit" class="btn btn-heading btn-block hover-up w-100">Log in</button>
                                            </div>
                                        </form>

                                        @if ($setting?->google_signin_enable == 1)
                                            <div class="mt-20">
                                                @include('auth.partials.google-button')
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    @include('auth.partials.submit-once')
@endsection

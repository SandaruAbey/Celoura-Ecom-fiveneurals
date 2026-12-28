@extends('layouts.home')

@section('simple-footer', '1')

@section('content')
    <main class="main pages sf-auth-page">
        @include('layouts.partials.page-crumbs', ['trail' => ['Create account' => null]])

        <div class="page-content pt-60 pb-80">
            <div class="container">
                <div class="row">
                    <div class="col-xl-8 col-lg-10 col-md-12 m-auto">
                        <div class="row g-4 align-items-center">
                            <div class="col-lg-6 pr-30 d-none d-lg-block">
                                <img class="border-radius-15 w-100" src="{{ asset('assets/nest/imgs/page/login-1.png') }}" alt="Create a Vendra account" />
                            </div>
                            <div class="col-lg-6 col-md-8 mx-auto">
                                <div class="login_wrap widget-taber-content background-white p-30">
                                    <div class="padding_eight_all bg-white">
                                        <div class="heading_s1 mb-25">
                                            <h1 class="mb-5">Create an Account</h1>
                                            <p class="mb-0">Already have an account? <a href="{{ route('login') }}" class="text-brand fw-700">Log in</a></p>
                                        </div>

                                        @if (session('url.intended') === route('cart.checkout'))
                                            <p class="sf-auth-notice">Create an account to check out. Your cart is saved.</p>
                                        @endif
                                        @if (session('error'))
                                            <p class="sf-auth-notice is-error">{{ session('error') }}</p>
                                        @endif

                                        <form method="POST" action="{{ route('register') }}">
                                            @csrf
                                            <div class="sf-field mb-15">
                                                <label class="sf-label" for="name">Name</label>
                                                <input class="sf-input" type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
                                                @error('name')<p class="sf-field-error">{{ $message }}</p>@enderror
                                            </div>

                                            <div class="sf-field mb-15">
                                                <label class="sf-label" for="email">Email</label>
                                                <input class="sf-input" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" autocapitalize="none" spellcheck="false" required>
                                                @error('email')<p class="sf-field-error">{{ $message }}</p>@enderror
                                            </div>

                                            <div class="mb-15">
                                                <x-password-input name="password" label="Password" auto="new-password" label-class="sf-label" placeholder="" />
                                            </div>
                                            <div class="mb-15">
                                                <x-password-input name="password_confirmation" label="Confirm password" auto="new-password" label-class="sf-label" placeholder="" />
                                            </div>

                                            @include('auth.partials.recaptcha')

                                            <div class="form-group mt-20 mb-15">
                                                <button type="submit" class="btn btn-heading btn-block hover-up w-100">Create account</button>
                                            </div>

                                            <p class="font-xs text-muted mb-0"><strong>Note:</strong> Your details are used to process your orders and manage your account.</p>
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

@extends('layouts.home')

@section('content')
    @php
        $invite = $request->boolean('invite');
        $logoSrc = is_file(public_path('assets/img/branding/logo.png'))
            ? asset('assets/img/branding/logo.png') . '?v=' . filemtime(public_path('assets/img/branding/logo.png'))
            : brand()->logoUrl();
    @endphp

    <main class="main">
        @include('layouts.partials.page-crumbs', ['title' => $invite ? 'Set Password' : 'Reset Password', 'trail' => [$invite ? 'Set Password' : 'Reset Password' => null]])

        <section class="login-area py-5">
            <div class="container">
                <div class="col-md-7 col-lg-5 mx-auto">
                    <div class="login-form celoura-auth-card">
                        <div class="login-header text-center mb-4">
                            <img src="{{ $logoSrc }}" alt="CelouraOnline" style="height: 82px; width: auto; margin: 0 auto 12px; display: block;">
                            <h2 class="h4 fw-bold mb-1" style="color: #160E4B;">{{ $invite ? 'Set Your Password' : 'Set New Password' }}</h2>
                            <p class="text-muted small mb-0">{{ $invite ? 'Choose a password to finish setting up your account.' : 'Choose a new password (at least 8 characters).' }}</p>
                        </div>

                        <form method="POST" action="{{ route('password.store') }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ $request->route('token') }}">
                            @if ($invite)
                                <input type="hidden" name="invite" value="1">
                            @endif

                            <div class="form-group mb-3">
                                <label class="form-label fw-semibold" for="email">Email Address</label>
                                <input class="form-control @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email', $request->email) }}" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-group mb-3">
                                <x-password-input name="password" label="New Password" auto="new-password" label-class="form-label fw-semibold" />
                            </div>

                            <div class="form-group mb-4">
                                <x-password-input name="password_confirmation" label="Confirm Password" auto="new-password" label-class="form-label fw-semibold" />
                            </div>

                            <button type="submit" class="theme-btn w-100 justify-content-center">
                                <i class="fa-solid fa-key"></i> {{ $invite ? 'Set Password' : 'Reset Password' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('auth.partials.submit-once')
@endsection

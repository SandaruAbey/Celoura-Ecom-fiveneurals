@extends('layouts.home')

@section('simple-footer', '1')

@section('content')
    <x-auth-page
        title="Set Your New Password"
        subtitle="For your security, please choose a new personal password before continuing."
        breadcrumb="Change Password"
    >
        <form method="POST" action="{{ route('password.force.update') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label class="form-label" for="forceNewPassword">New Password</label>
                <input class="form-control @error('password') is-invalid @enderror" type="password" id="forceNewPassword" name="password"
                    required autocomplete="new-password" autofocus placeholder="At least 8 characters">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label class="form-label" for="forceNewPasswordConfirm">Confirm New Password</label>
                <input class="form-control" type="password" id="forceNewPasswordConfirm" name="password_confirmation"
                    required autocomplete="new-password" placeholder="Re-enter your new password">
            </div>

            <button class="theme-btn w-100 justify-content-center" type="submit">
                Save New Password &amp; Continue
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center mt-3">
            @csrf
            <button type="submit" class="btn btn-link btn-sm text-muted text-decoration-none">Sign out instead</button>
        </form>
    </x-auth-page>
@endsection

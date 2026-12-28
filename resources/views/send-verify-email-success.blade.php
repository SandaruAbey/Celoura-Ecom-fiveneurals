@extends('layouts.home')

@section('content')
    <x-auth-page title="Check your email" icon="mail" lead="We have sent a verification link to the address below. Click it to activate your account, then log in.">
        <p class="sf-auth-email">{{ $email }}</p>

        @if (session('cart_saved'))
            <p class="sf-auth-notice">Your cart is saved to your account and will be there when you log in, on any device.</p>
        @endif
        @if (session('status') == 'verification-link-sent')
            <p class="sf-auth-notice">If this address still needs verifying, a new link is on its way. It can take a few minutes, so please check your spam folder too.</p>
        @endif
        @error('email')<p class="sf-auth-notice is-error">{{ $message }}</p>@enderror

        <div class="sf-auth-actions">
            <form class="sf-auth-form" method="POST" action="{{ route('verification.resend') }}">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <button class="sf-btn-dark" type="submit">Resend email</button>
            </form>

            <a class="sf-link" href="{{ route('login') }}">Back to login</a>
        </div>
    </x-auth-page>

    @include('auth.partials.submit-once')
@endsection

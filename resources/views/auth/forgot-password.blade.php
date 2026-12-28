@extends('layouts.home')

@section('content')
    <x-auth-page title="Forgot your password?" icon="lock" lead="Not to worry. Enter your email address and we will send you a link to choose a new password.">
        @if (session('status'))
            <p class="sf-auth-notice">{{ session('status') }}</p>
        @endif

        <form class="sf-auth-form" method="POST" action="{{ route('password.email') }}">
            @csrf

            <div class="sf-field">
                <label class="visually-hidden" for="email">Email</label>
                <input class="sf-input" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Email *" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                @error('email')<p class="sf-field-error">{{ $message }}</p>@enderror
            </div>

            <div class="sf-auth-options">
                <a class="sf-link" href="{{ route('login') }}">Back to login</a>
            </div>

            <button class="sf-btn-dark" type="submit">Send reset link</button>
        </form>
    </x-auth-page>

    @include('auth.partials.submit-once')
@endsection

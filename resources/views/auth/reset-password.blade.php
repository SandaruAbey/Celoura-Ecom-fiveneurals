@extends('layouts.home')

@section('content')
    <main class="sf-shop-page sf-auth-page">
        @include('layouts.partials.page-crumbs', ['trail' => ['My Account' => null]])

        <div class="sf-page-content">
            <div class="sf-container">
                <div class="sf-auth-row">
                    <div class="sf-auth-reset">
                        <div class="sf-auth-reset-head">
                            <span class="sf-auth-icon">@include('layouts.partials.sf-icon', ['name' => 'key'])</span>
                            @php $invite = $request->boolean('invite'); @endphp
                            <h2 class="sf-auth-heading">{{ $invite ? 'Set your password' : 'Set new password' }}</h2>
                            <p class="sf-auth-lead">{{ $invite ? 'Welcome to the team. Choose a password to finish setting up your account.' : "Please create a new password that you don't use on any other site." }}</p>
                        </div>

                        <div class="sf-auth-reset-form">
                            <form class="sf-auth-form" method="POST" action="{{ route('password.store') }}">
                                @csrf
                                <input type="hidden" name="token" value="{{ $request->route('token') }}">
                                @if ($invite)
                                    <input type="hidden" name="invite" value="1">
                                @endif

                                <div class="sf-field">
                                    <label class="visually-hidden" for="email">Email</label>
                                    <input class="sf-input" type="email" id="email" name="email" value="{{ old('email', $request->email) }}" placeholder="Email *" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                                    @error('email')<p class="sf-field-error">{{ $message }}</p>@enderror
                                </div>

                                <x-password-input name="password" label="Password" auto="new-password" />
                                <x-password-input name="password_confirmation" label="Confirm your password" auto="new-password" />

                                <button class="sf-btn-dark" type="submit">Reset password</button>
                            </form>
                        </div>

                        <div class="sf-auth-reset-rules">
                            <h6>Password must:</h6>
                            <p>Be at least 8 characters long</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    @include('auth.partials.submit-once')
@endsection

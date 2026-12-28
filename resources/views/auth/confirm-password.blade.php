@extends('layouts.home')

@section('content')
    <x-auth-page title="Confirm your password" icon="lock" lead="This is a secure area. Please confirm your password before continuing.">
        <form class="sf-auth-form" method="POST" action="{{ route('password.confirm') }}">
            @csrf

            <x-password-input name="password" label="Your password" auto="current-password" />

            <button class="sf-btn-dark" type="submit">Confirm</button>
        </form>
    </x-auth-page>

    @include('auth.partials.submit-once')
@endsection

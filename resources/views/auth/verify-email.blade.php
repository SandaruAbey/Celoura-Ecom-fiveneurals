@extends('layouts.home')

@section('content')
    <x-auth-page title="Verify your email" icon="mail" lead="Please click the link we emailed you. If it has not arrived, we can send another.">

        <div class="sf-auth-actions">
            <form class="sf-auth-form" method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button class="sf-btn-dark" type="submit">Resend email</button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="sf-text-btn" type="submit">Log out</button>
            </form>
        </div>
    </x-auth-page>

    @include('auth.partials.submit-once')
@endsection

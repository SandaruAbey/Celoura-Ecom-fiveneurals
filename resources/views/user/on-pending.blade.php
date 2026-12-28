@extends('layouts.home')

@section('content')
    <x-auth-page title="Pending approval" icon="clock" lead="Thank you for signing up. Your account is currently under review by our team.">
        @if (session('cart_saved'))
            <p class="sf-auth-notice">Your cart is saved to your account and will be there when you log in.</p>
        @endif

        <a class="sf-order-btn" href="/">@include('layouts.partials.sf-icon', ['name' => 'home'])Back to home</a>
    </x-auth-page>
@endsection

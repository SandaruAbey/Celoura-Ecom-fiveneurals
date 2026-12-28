@extends('emails.layouts.brand')

@section('title', 'Your account is ready')
@section('badge', 'Account Approved')
@section('hero_title', 'Your Account Is Ready')
@section('hero_subtitle', 'Welcome to ' . brand()->siteName() . ' — you can now sign in.')

@section('content')
    @php $accent = brand()->emailAccentColor(); @endphp

    <p style="margin:0 0 12px;font-size:15px;font-weight:600;color:#17171A;">Hello {{ $user->name }},</p>
    <p style="margin:0 0 24px;color:#3F3F46;">
        Good news: your account has been approved. You can now sign in with the email and password you chose.
    </p>
    <p style="margin:0;">
        <a href="{{ route('login') }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:10px;">
            Sign in
        </a>
    </p>
@endsection

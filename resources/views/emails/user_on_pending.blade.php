@extends('emails.layouts.brand')

@section('title', 'Your Account Is Under Review')
@section('badge', 'Pending Approval')
@section('hero_title', 'Account Under Review')
@section('hero_subtitle', 'Thanks for signing up with ' . brand()->siteName() . '.')

@section('content')
    @php
        $accent = brand()->emailAccentColor();
        $accentSoft = brand()->mixWithWhite($accent, 0.10);
    @endphp

    <p style="margin:0 0 12px;font-size:15px;font-weight:600;color:#17171A;">Hello {{ $user->name }},</p>
    <p style="margin:0 0 20px;color:#3F3F46;">
        Thank you for signing up with {{ brand()->siteName() }}. Your account is currently under review by our team.
    </p>

    <div style="background-color:{{ $accentSoft }};border-left:3px solid {{ $accent }};border-radius:0 10px 10px 0;padding:14px 16px;margin-bottom:20px;font-size:13.5px;color:#3F3F46;">
        <strong style="display:block;color:#17171A;margin-bottom:4px;">Status: Pending Approval</strong>
        Our administrators are reviewing your account details. Once approved, you will receive a confirmation email and can sign in right away.
    </div>

    <p style="margin:0 0 18px;color:#3F3F46;">
        We appreciate your patience and will notify you as soon as your account is activated.
    </p>

    <p style="margin:0;">
        <a href="{{ route('contact') }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:11px 22px;border-radius:10px;">
            Contact Support
        </a>
    </p>
@endsection

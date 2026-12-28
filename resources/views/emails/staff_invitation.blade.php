@extends('emails.layouts.brand')

@section('title', 'You are invited to ' . brand()->siteName())
@section('badge', 'Team Invitation')
@section('hero_title', 'You Are Invited to Join ' . brand()->siteName())
@section('hero_subtitle', 'Set your password to activate your staff account.')

@section('content')
    @php $accent = brand()->emailAccentColor(); @endphp

    <p style="margin:0 0 12px;font-size:15px;font-weight:600;color:#17171A;">Hello {{ $user->name }},</p>
    <p style="margin:0 0 14px;color:#3F3F46;">
        {{ $invitedBy ? $invitedBy . ' has invited you' : 'You have been invited' }} to help run the {{ brand()->siteName() }} store as <strong style="color:#17171A;">{{ $role }}</strong>.
    </p>
    <p style="margin:0 0 24px;color:#3F3F46;">Choose a password to finish setting up your account.</p>

    <p style="margin:0 0 24px;">
        <a href="{{ $url }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:10px;">
            Set your password
        </a>
    </p>

    <div style="background-color:#FAFAFA;border:1px solid #EBEBED;border-radius:10px;padding:12px 14px;font-size:12.5px;color:#6B6B73;line-height:1.55;">
        This link works for 7 days. If it has expired, ask the person who invited you to send a new one. If you were not expecting this, you can safely ignore this email.
    </div>
@endsection

@section('footer_note')
    Sign in later at <a href="{{ route('login') }}" style="color:{{ brand()->emailAccentColor() }};text-decoration:none;">{{ route('login') }}</a>
@endsection

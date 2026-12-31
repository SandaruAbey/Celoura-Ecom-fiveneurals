@extends('emails.layouts.brand')

@section('title', 'Password Updated')
@section('badge', 'Account Security')

@section('content')
    <h1 style="margin: 0 0 12px; font-size: 20px; font-weight: 700; color: #160E4B;">
        Hello {{ $user->name }},
    </h1>
    <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #475569;">
        An administrator at <strong>{{ brand()->siteName() }}</strong> has set a new password for your account (<strong>{{ $user->email }}</strong>).
    </p>

    <div style="margin: 18px 0; padding: 16px 18px; border-radius: 12px; background: #FFF5FA; border: 1px solid #F8C4E2;">
        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #64748b; margin-bottom: 6px;">
            Your New Password
        </div>
        <div style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 18px; font-weight: 700; letter-spacing: 0.04em; color: #160E4B; word-break: break-all;">
            {{ $plainPassword }}
        </div>
    </div>

    @if ($mustChangePassword)
        <p style="margin: 0 0 18px; font-size: 13.5px; line-height: 1.6; color: #b45309; background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 10px 14px;">
            <strong>Security note:</strong> You will be asked to choose your own new password the next time you sign in.
        </p>
    @endif

    <p style="margin: 20px 0 8px;">
        <a href="{{ route('login') }}"
            style="display: inline-block; padding: 11px 22px; border-radius: 10px; background: {{ brand()->emailAccentColor() }}; color: #ffffff; text-decoration: none; font-weight: 600; font-size: 14px;">
            Sign In to {{ brand()->siteName() }}
        </a>
    </p>

    <p style="margin: 16px 0 0; font-size: 12.5px; color: #64748b;">
        If you did not expect this change, please contact your administrator immediately.
    </p>
@endsection

@extends('emails.layouts.brand')

@section('title', $subject ?? brand()->siteName())
@section('badge', 'Account')
@section('hero_title', $greeting ?? 'Hello!')

@section('content')
    @php $accent = brand()->emailAccentColor(); @endphp

    @foreach ($introLines as $line)
        <p style="margin:0 0 14px;color:#3F3F46;">{{ $line }}</p>
    @endforeach

    @isset($actionText)
        <p style="margin:22px 0;">
            <a href="{{ $actionUrl }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:10px;">
                {{ $actionText }}
            </a>
        </p>
    @endisset

    @foreach ($outroLines as $line)
        <p style="margin:0 0 12px;color:#3F3F46;">{{ $line }}</p>
    @endforeach

    @if (! empty($salutation))
        <p style="margin:18px 0 0;font-weight:500;color:#17171A;">{{ $salutation }}</p>
    @else
        <p style="margin:18px 0 0;color:#52525B;">Regards,<br><strong style="color:#17171A;">{{ brand()->siteName() }}</strong></p>
    @endif

    @isset($actionText)
        <div style="margin-top:22px;padding-top:16px;border-top:1px solid #EBEBED;font-size:12px;color:#71717A;word-break:break-all;">
            If you're having trouble clicking the "{{ $actionText }}" button, copy and paste the URL below into your web browser:<br>
            <a href="{{ $actionUrl }}" style="color:{{ $accent }};text-decoration:none;">{{ $actionUrl }}</a>
        </div>
    @endisset
@endsection

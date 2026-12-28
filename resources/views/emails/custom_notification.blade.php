@extends('emails.layouts.brand')

@section('title', $title)
@section('badge', \App\Models\NotificationLog::CATEGORIES[$category] ?? ucfirst($category))
@section('hero_title', $title)

@section('content')
    @php $accent = brand()->emailAccentColor(); @endphp

    <p style="margin:0 0 12px;font-size:14px;font-weight:600;color:#17171A;">Hello {{ $recipientName }},</p>

    <div style="margin:0 0 24px;font-size:14.5px;line-height:1.65;color:#3F3F46;">
        {!! nl2br(e($messageBody)) !!}
    </div>

    @if (! empty($actionUrl))
        <p style="margin:0;">
            <a href="{{ $actionUrl }}" style="display:inline-block;background-color:{{ $accent }};color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 24px;border-radius:10px;">
                {{ $actionText ?: 'Learn more' }}
            </a>
        </p>
    @endif
@endsection

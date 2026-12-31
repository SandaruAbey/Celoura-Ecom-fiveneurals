{{-- User avatar: shows uploaded profile picture when present, else initial letter --}}
@props(['user', 'size' => 44])
@php
    $initial = mb_strtoupper(mb_substr(trim((string) ($user->name ?? '')), 0, 1)) ?: '?';
    $avatarUrl = method_exists($user, 'avatarUrl') ? $user->avatarUrl() : null;
@endphp
@if ($avatarUrl)
    <span {{ $attributes->merge(['class' => 'adm-avatar']) }} style="--ad-avatar-size: {{ $size }}px; overflow: hidden;" aria-hidden="true">
        <img src="{{ $avatarUrl }}" alt="{{ $user->name }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: inherit; display: block;" loading="lazy">
    </span>
@else
    <span {{ $attributes->merge(['class' => 'adm-avatar is-initials']) }} style="--ad-avatar-size: {{ $size }}px" aria-hidden="true">{{ $initial }}</span>
@endif

{{-- Initial avatar matching Design.html --}}
@props(['user', 'size' => 44])
@php
    $initial = mb_strtoupper(mb_substr(trim((string) $user->name), 0, 1)) ?: '?';
@endphp
<span {{ $attributes->merge(['class' => 'adm-avatar is-initials']) }} style="--ad-avatar-size: {{ $size }}px" aria-hidden="true">{{ $initial }}</span>

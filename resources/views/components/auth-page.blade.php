{{-- Single-column page used by password, email verification, and account notice steps. --}}
@props(['title', 'crumb' => null, 'icon' => null, 'lead' => null])

@php
    $faIcon = match ($icon) {
        'mail' => 'fa-regular fa-envelope-open',
        'lock' => 'fa-solid fa-lock',
        'key' => 'fa-solid fa-key',
        'clock' => 'fa-regular fa-clock',
        default => 'fa-solid fa-sparkles',
    };
    $logoSrc = is_file(public_path('assets/img/branding/logo.png'))
        ? asset('assets/img/branding/logo.png') . '?v=' . filemtime(public_path('assets/img/branding/logo.png'))
        : brand()->logoUrl();
@endphp

<main class="main">
    @include('layouts.partials.page-crumbs', ['title' => $crumb ?? $title, 'trail' => [$crumb ?? $title => null]])

    <section class="login-area py-5">
        <div class="container">
            <div class="col-md-7 col-lg-5 mx-auto">
                <div class="login-form celoura-auth-card text-center">
                    <div class="mb-3">
                        <img src="{{ $logoSrc }}" alt="CelouraOnline" style="height: 68px; width: auto; margin: 0 auto 14px; display: block;">
                        @if ($icon)
                            <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle"
                                style="width: 64px; height: 64px; background: #FEEDF7; color: #F82BA9; font-size: 26px;">
                                <i class="{{ $faIcon === 'fa-solid fa-sparkles' ? 'fa-solid fa-circle-info' : $faIcon }}" aria-hidden="true"></i>
                            </div>
                        @endif
                        <h2 class="h4 fw-semibold mb-2" style="color: #160E4B;">{{ $title }}</h2>
                        @if ($lead)
                            <p class="text-muted small mb-0">{{ $lead }}</p>
                        @endif
                    </div>

                    <div class="mt-3 text-start">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

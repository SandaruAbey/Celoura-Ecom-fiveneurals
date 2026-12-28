{{-- Single-column page used by the password and email verification steps. --}}
@props(['title', 'crumb' => null, 'icon' => null, 'lead' => null])

<main class="main pages sf-auth-page">
    @include('layouts.partials.page-crumbs', ['trail' => ['My Account' => null]])

    <div class="page-content pt-60 pb-80">
        <div class="container">
            <div class="row">
                <div class="col-xl-5 col-lg-6 col-md-8 m-auto">
                    <div class="login_wrap widget-taber-content background-white p-30">
                        <div class="heading_s1 mb-20">
                            @if ($icon)
                                <div class="mb-15 text-brand">
                                    @include('layouts.partials.sf-icon', ['name' => $icon])
                                </div>
                            @endif
                            <h2 class="mb-10">{{ $title }}</h2>
                            @if ($lead)
                                <p class="text-muted mb-0">{{ $lead }}</p>
                            @endif
                        </div>
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

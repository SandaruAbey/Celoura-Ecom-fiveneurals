@extends('layouts.home')

@section('content')
    <main class="main">
        @include('layouts.partials.page-crumbs', ['title' => 'Page Not Found', 'trail' => ['404' => null]])

        <section class="py-5">
            <div class="container">
                <div class="col-lg-6 mx-auto text-center py-4">
                    <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle"
                        style="width: 96px; height: 96px; background: #FEEDF7; color: #F82BA9; font-size: 40px;">
                        <i class="fa-solid fa-gift"></i>
                    </div>
                    <h1 class="display-4 fw-bold mb-2" style="color: #F82BA9;">404</h1>
                    <h2 class="h4 fw-semibold mb-3" style="color: #160E4B;">Oops! Page Not Found</h2>
                    <p class="text-muted mb-4">
                        The link you clicked may be broken or the page may have been removed.
                        Explore our <a href="{{ route('search') }}" style="color: #F82BA9; font-weight: 600;">gift collection</a> or <a href="{{ route('contact') }}" style="color: #F82BA9; font-weight: 600;">contact us</a>.
                    </p>
                    <form action="{{ route('search') }}" method="GET" role="search" class="d-flex gap-2 mx-auto mb-4" style="max-width: 420px;">
                        <input class="form-control" type="search" name="q" placeholder="Search gifts & fancy items..." />
                        <button class="theme-btn px-3" type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </form>
                    <a class="theme-btn" href="{{ url('/') }}">
                        <i class="fa-solid fa-house"></i> Back To Home
                    </a>
                </div>
            </div>
        </section>
    </main>
@endsection

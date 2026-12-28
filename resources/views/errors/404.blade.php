@extends('layouts.home')

@section('content')
    <main class="main page-404">
        <div class="page-content pt-80 pb-80">
            <div class="container">
                <div class="row">
                    <div class="col-xl-8 col-lg-10 col-md-12 m-auto text-center">
                        <p class="mb-20">
                            <img src="{{ asset('assets/nest/imgs/page/page-404.png') }}" alt="404 Page Not Found" class="hover-up" style="max-width: 320px;" />
                        </p>
                        <h1 class="display-2 mb-20">Page Not Found</h1>
                        <p class="font-lg text-grey-700 mb-30">
                            The link you clicked may be broken or the page may have been removed.<br />
                            Visit the <a href="/" class="text-brand"><span>Homepage</span></a> or <a href="{{ route('contact') }}" class="text-brand"><span>Contact us</span></a> about the problem.
                        </p>
                        <div class="search-form mx-auto mb-30" style="max-width: 420px;">
                            <form action="{{ route('search') }}" method="GET" role="search" class="d-flex gap-2">
                                <label class="visually-hidden" for="sf404Search">Search</label>
                                <input class="sf-input flex-grow-1" type="search" id="sf404Search" name="q" placeholder="Search..." />
                                <button class="btn btn-sm px-3" type="submit" aria-label="Search"><i class="fi-rs-search"></i></button>
                            </form>
                        </div>
                        <a class="btn btn-default submit-auto-width font-xs hover-up mt-10" href="/">
                            <i class="fi-rs-home mr-5"></i> Back To Home Page
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection

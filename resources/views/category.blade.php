@extends('layouts.home')

@section('content')
    @php
        $nestCatIcons = [
            'assets/nest/imgs/theme/icons/category-1.svg',
            'assets/nest/imgs/theme/icons/category-2.svg',
            'assets/nest/imgs/theme/icons/category-3.svg',
            'assets/nest/imgs/theme/icons/category-4.svg',
            'assets/nest/imgs/theme/icons/category-5.svg',
            'assets/nest/imgs/theme/icons/category-6.svg',
            'assets/nest/imgs/theme/icons/category-7.svg',
            'assets/nest/imgs/theme/icons/category-8.svg',
            'assets/nest/imgs/theme/icons/category-9.svg',
            'assets/nest/imgs/theme/icons/category-10.svg',
        ];
    @endphp

    <main class="main">
        @include('layouts.partials.shop-head', [
            'title' => 'All Categories',
            'crumbs' => ['Categories' => null],
        ])

        <div class="container mb-80">
            <p class="mb-25">We found <strong class="text-brand">{{ $categories->count() }}</strong> {{ $categories->count() === 1 ? 'category' : 'categories' }} for you!</p>

            @if ($categories->isNotEmpty())
                <div class="row g-3" id="categoryGrid">
                    @foreach ($categories as $category)
                        <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 col-6">
                            <a class="card-1 d-flex flex-column align-items-center text-center p-4 border rounded-4 h-100 text-decoration-none hover-up bg-white"
                                href="{{ route('category.filter', $category->slug) }}">
                                <figure class="mb-15 rounded-circle" style="width: 68px; height: 68px; display: flex; align-items: center; justify-content: center; background: var(--theme-color-light); color: var(--theme-color); font-size: 26px;">
                                    @if ($category->icon_class)
                                        <i class="{{ $category->icon_class }}" aria-hidden="true"></i>
                                    @elseif ($category->icon)
                                        <img src="{{ asset('storage/icons/' . $category->icon) }}" alt="{{ $category->name }}" style="max-width: 44px; max-height: 44px; object-fit: contain;" loading="lazy" />
                                    @else
                                        <i class="{{ \App\Support\CategoryIcons::fallbackForIndex($loop->index) }}" aria-hidden="true"></i>
                                    @endif
                                </figure>
                                <h6 class="mb-5 text-heading">{{ $category->name }}</h6>
                                <span class="font-xs text-brand fw-700">{{ $category->products_count }} {{ $category->products_count === 1 ? 'item' : 'items' }}</span>
                                @if ($category->description)
                                    <span class="font-xs text-muted mt-5">{{ Str::limit($category->description, 60) }}</span>
                                @endif
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-5 px-3 border rounded-4 bg-light">
                    <i class="fi-rs-apps fs-1 text-brand d-block mb-3"></i>
                    <h4>No categories found</h4>
                    <p class="text-muted mb-20">Categories will appear here once they are added.</p>
                    <a class="btn btn-sm" href="{{ route('search') }}">View All Products</a>
                </div>
            @endif
        </div>
    </main>
@endsection

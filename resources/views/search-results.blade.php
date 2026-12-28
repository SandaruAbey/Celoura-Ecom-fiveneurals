@extends('layouts.home')

@section('content')
    @php
        $crumbs = ['Shop' => $searchTitle === 'All Products' ? null : route('search')];
        if ($searchTitle !== 'All Products') {
            $crumbs[$searchTitle] = null;
        }
    @endphp

    <main class="main" id="search-results">
        @include('layouts.partials.shop-head', [
            'title' => $searchTitle,
            'description' => $categoryDescription,
            'crumbs' => $crumbs,
            'tags' => $categoryTags,
        ])

        <div class="container mb-30">
            <!-- Mobile Search Bar -->
            <form class="d-flex d-lg-none mb-20 gap-2" method="GET" action="{{ route('search') }}" role="search">
                @foreach ($selectedCategories as $selectedCategory)
                    <input type="hidden" name="categories[]" value="{{ $selectedCategory }}">
                @endforeach
                @foreach (['stock_filter', 'deals', 'sort', 'show', 'min_price', 'max_price'] as $carried)
                    @if (is_string(request($carried)) && request($carried) !== '')
                        <input type="hidden" name="{{ $carried }}" value="{{ request($carried) }}">
                    @endif
                @endforeach
                <input class="sf-input flex-grow-1" type="search" name="qmobile" value="{{ $searchTerm ?? '' }}" placeholder="Search for items..." aria-label="Search products" />
                <button class="btn btn-sm px-3" type="submit" aria-label="Search"><i class="fi-rs-search"></i></button>
            </form>

            <!-- Shop Grid - Left Sidebar (row flex-row-reverse puts sidebar left on desktop, main first in DOM) -->
            <div class="row flex-row-reverse">
                <div class="col-lg-4-5">
                    <div class="shop-product-fillter d-flex align-items-center justify-content-between mb-25">
                        <div class="totall-product">
                            <p class="mb-0">We found <strong class="text-brand">{{ $products->total() }}</strong> {{ $products->total() === 1 ? 'item' : 'items' }} for you!</p>
                        </div>

                        <div class="sort-by-product-area d-flex align-items-center gap-2">
                            <button class="btn btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sfFilters" aria-controls="sfFilters">
                                <i class="fi-rs-filter mr-5"></i>Filters
                            </button>
                            <x-sort-menu icon="grid" label="Show" param="show" :options="$showOptions" :current="$show" />
                            <x-sort-menu icon="sort" label="Sort by" param="sort" :options="$sortOptions" :current="$sort" />
                        </div>
                    </div>

                    @if ($products->isNotEmpty())
                        <div class="row product-grid g-3" id="sfShopGrid">
                            @foreach ($products as $product)
                                <div class="col-xl-1-5 col-lg-3 col-md-4 col-sm-6 col-6">
                                    <x-product-card :product="$product" :config="$config" />
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-5 px-3 border rounded-4 bg-light">
                            <i class="fi-rs-search fs-1 text-brand d-block mb-3"></i>
                            <h4 class="mb-10">No products found</h4>
                            <p class="text-muted mb-20">Try adjusting your filters or search terms.</p>
                            <a class="btn btn-sm" href="{{ route('search') }}">View All Products</a>
                        </div>
                    @endif

                    {{ $products->links('components.pagination') }}

                    @if ($deals->isNotEmpty())
                        <section class="section-padding pb-5 pt-30" id="sfDealsSection">
                            <div class="section-title d-flex align-items-center justify-content-between mb-25">
                                <h3 class="mb-0">Deals Of The Day</h3>
                                <a class="show-all" href="{{ route('search', ['deals' => 1]) }}">
                                    All Deals <i class="fi-rs-angle-right"></i>
                                </a>
                            </div>
                            <div class="row g-3">
                                @foreach ($deals as $deal)
                                    <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                                        <x-deal-card :product="$deal" :config="$config" />
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>

                <!-- Left Sidebar -->
                <aside class="col-lg-1-5 primary-sidebar sticky-sidebar">
                    @include('layouts.partials.shop-filters')
                    @include('layouts.partials.shop-side-extras')
                </aside>
            </div>
        </div>
    </main>

    @include('layouts.partials.deal-countdown-script')
    @include('layouts.partials.shop-scripts')
@endsection

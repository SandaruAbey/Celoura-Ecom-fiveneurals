@extends('layouts.home')

@section('content')
    @php
        $tabCategories = $products->pluck('category')->filter()->unique('id')->take(6);
        $rankedLists = [
            'Top Selling' => $popularProducts->take(3),
            'Trending Products' => $trendingProducts,
            'Recently added' => $products->take(3),
            'Top Rated' => $topRatedProducts,
        ];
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
        $heroSlides = collect();
        if (isset($banners) && $banners->isNotEmpty()) {
            foreach ($banners as $banner) {
                $heroSlides->push([
                    'image' => asset('storage/banners/' . $banner->image),
                    'title' => $banner->title ?: ($config?->hero_title ?: 'Don\'t miss amazing daily deals'),
                    'subtitle' => $banner->subtitle ?: ($config?->hero_description ?: 'Fresh curated essentials delivered right to your door.'),
                ]);
            }
        }
        if ($heroSlides->isEmpty()) {
            $heroSlides->push([
                'image' => asset('assets/img/storefront/hero-spices-1920.jpg'),
                'title' => $config?->hero_title ?: "Don't miss amazing\ndaily deals",
                'subtitle' => $config?->hero_description ?: 'Sign up for the newsletter and discover fresh arrivals at Vendra',
            ]);
            $heroSlides->push([
                'image' => asset('assets/img/storefront/hero-spoons-1920.jpg'),
                'title' => "Fresh & Curated\nBig Discounts",
                'subtitle' => 'Save on top-rated products across every category',
            ]);
        }
    @endphp

    <main class="main">
        <!-- Home 3 Main Layout: Left Sidebar + Right Hero, Products, Deals & Banners -->
        <div class="container mb-30">
            <div class="row flex-row-reverse">
                <div class="col-lg-4-5">
                    <!-- Hero Slider -->
                    <section class="home-slider position-relative mb-30">
                        <div class="home-slide-cover mt-30" id="vendraHeroSlider">
                            @foreach ($heroSlides as $slide)
                                <div class="vendra-hero-slide" data-hero-slide @unless ($loop->first) hidden @endunless
                                    style="background-image: url('{{ $slide['image'] }}')">
                                    <div class="slider-content">
                                        <h1 class="display-2 mb-25">{!! nl2br(e($slide['title'])) !!}</h1>
                                        <p class="mb-35">{{ $slide['subtitle'] }}</p>
                                        <form class="form-subcriber d-flex" action="{{ route('subscribe') }}" method="POST">
                                            @csrf
                                            <input type="email" name="email" placeholder="Your email address" aria-label="Email address" required />
                                            <button class="btn" type="submit">Subscribe</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach

                            @if ($heroSlides->count() > 1)
                                <button type="button" class="vendra-hero-nav is-prev" data-hero-step="-1" aria-label="Previous slide">
                                    <i class="fi-rs-angle-left"></i>
                                </button>
                                <button type="button" class="vendra-hero-nav is-next" data-hero-step="1" aria-label="Next slide">
                                    <i class="fi-rs-angle-right"></i>
                                </button>
                                <div class="vendra-hero-controls">
                                    @foreach ($heroSlides as $slide)
                                        <button type="button" class="vendra-hero-dot @if ($loop->first) is-active @endif"
                                            data-hero-dot="{{ $loop->index }}" aria-label="Go to slide {{ $loop->iteration }}"></button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>
                    <!-- End Hero Slider -->

                    @if ($products->isNotEmpty())
                        <!-- Popular Products with Category Tabs -->
                        <section class="product-tabs section-padding position-relative pt-10 pb-20">
                            <div class="section-title style-2 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-25">
                                <h3 class="mb-0">Popular Products</h3>
                                <ul class="nav nav-tabs links border-0" id="sfProductTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" type="button" data-category="all" aria-pressed="true">All</button>
                                    </li>
                                    @foreach ($tabCategories as $tabCategory)
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" type="button" data-category="{{ $tabCategory->id }}" aria-pressed="false">{{ $tabCategory->name }}</button>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="row product-grid-4 g-3" id="sfPopularGrid">
                                @foreach ($products as $product)
                                    <div class="col-xl-1-5 col-lg-3 col-md-4 col-sm-6 col-6" data-category="{{ $product->category_id }}" @if ($loop->index >= 10) hidden @endif>
                                        <x-product-card :product="$product" :config="$config" />
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if ($deals->isNotEmpty())
                        <!-- Deals Of The Day -->
                        <section class="section-padding pb-20 pt-10" id="sfDealsSection">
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

                    <!-- 3 Promo Banners (Home 3 Style) -->
                    <section class="banners mt-20 mb-20">
                        <div class="row g-3">
                            <div class="col-lg-4 col-md-6">
                                <div class="banner-img">
                                    <img src="{{ asset('assets/nest/imgs/banner/banner-1.png') }}" alt="Everyday Fresh" loading="lazy" />
                                    <div class="banner-text">
                                        <h4>Everyday Fresh &amp;<br />Clean with Our<br />Products</h4>
                                        <a href="{{ route('search') }}" class="btn btn-xs">Shop Now <i class="fi-rs-arrow-small-right"></i></a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6">
                                <div class="banner-img">
                                    <img src="{{ asset('assets/nest/imgs/banner/banner-2.png') }}" alt="Healthy Essentials" loading="lazy" />
                                    <div class="banner-text">
                                        <h4>Make your Shopping<br />Healthy and Easy</h4>
                                        <a href="{{ route('search', ['sort' => 'featured']) }}" class="btn btn-xs">Shop Now <i class="fi-rs-arrow-small-right"></i></a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 d-md-none d-lg-flex">
                                <div class="banner-img mb-sm-0">
                                    <img src="{{ asset('assets/nest/imgs/banner/banner-3.png') }}" alt="Best Products Online" loading="lazy" />
                                    <div class="banner-text">
                                        <h4>The best Quality<br />Products Online</h4>
                                        <a href="{{ route('categories.frontend') }}" class="btn btn-xs">Shop Now <i class="fi-rs-arrow-small-right"></i></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Admin-Configured Home Collections -->
                    @foreach ($productLists as $productList)
                        @if ($productList->products->isNotEmpty())
                            <section class="section-padding pt-20 pb-20">
                                <div class="section-title mb-20">
                                    <h3 class="mb-0">{{ $productList->name }}</h3>
                                </div>
                                <div class="row product-grid-4 g-3">
                                    @foreach ($productList->products as $product)
                                        <div class="col-xl-1-5 col-lg-3 col-md-4 col-sm-6 col-6">
                                            <x-product-card :product="$product" :config="$config" />
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    @endforeach
                </div>

                <!-- Left Sidebar (Home 3) -->
                <aside class="col-lg-1-5 primary-sidebar sticky-sidebar pt-30">
                    <div class="d-lg-none mb-20">
                        <button class="btn btn-sm w-100" type="button" data-bs-toggle="offcanvas" data-bs-target="#sfFilters" aria-controls="sfFilters">
                            <i class="fi-rs-filter mr-5"></i> Browse Categories &amp; Filters
                        </button>
                    </div>
                    @include('layouts.partials.shop-filters')
                    @include('layouts.partials.shop-side-extras')
                </aside>
            </div>
        </div>

        <!-- Shop by Categories -->
        @if ($categories->isNotEmpty())
            <section class="popular-categories section-padding pt-20 pb-20">
                <div class="container">
                    <div class="section-title d-flex flex-wrap align-items-center justify-content-between gap-2 mb-25">
                        <div class="title d-flex align-items-center gap-3 flex-wrap">
                            <h3 class="mb-0">Shop by Categories</h3>
                            <a class="show-all" href="{{ route('categories.frontend') }}">
                                All Categories <i class="fi-rs-angle-right"></i>
                            </a>
                        </div>
                    </div>
                    <div class="vendra-cat-scroller">
                        @foreach ($categories as $category)
                            <a class="card-1" href="{{ route('category.filter', $category->slug) }}">
                                <figure>
                                    @if ($category->icon)
                                        <img src="{{ asset('storage/icons/' . $category->icon) }}" alt="{{ $category->name }}" loading="lazy" />
                                    @else
                                        <img src="{{ asset($nestCatIcons[$loop->index % count($nestCatIcons)]) }}" alt="{{ $category->name }}" loading="lazy" />
                                    @endif
                                </figure>
                                <h6>{{ $category->name }}</h6>
                                <span>{{ $category->products_count ?? 0 }} items</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <!-- 4-Column Ranked Product Lists -->
        @if ($products->isNotEmpty())
            <section class="section-padding mb-30 pt-20">
                <div class="container">
                    <div class="row g-4">
                        @foreach ($rankedLists as $listTitle => $listProducts)
                            <div class="col-xl-3 col-lg-4 col-md-6">
                                <h4 class="section-title style-1 mb-25">{{ $listTitle }}</h4>
                                <div class="product-list-small">
                                    @foreach ($listProducts as $product)
                                        <x-product-row :product="$product" :config="$config" />
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </main>

    @include('layouts.partials.deal-countdown-script')
    @include('layouts.partials.shop-scripts')

    <script>
        (function () {
            // Hero slider rotation & controls
            const slides = Array.from(document.querySelectorAll('[data-hero-slide]'));
            const dots = Array.from(document.querySelectorAll('[data-hero-dot]'));
            if (slides.length > 1) {
                let current = 0;
                const showSlide = function (index) {
                    current = (index + slides.length) % slides.length;
                    slides.forEach((s, i) => { s.hidden = i !== current; });
                    dots.forEach((d, i) => { d.classList.toggle('is-active', i === current); });
                };
                document.querySelectorAll('[data-hero-step]').forEach(function (btn) {
                    btn.addEventListener('click', () => showSlide(current + Number(btn.dataset.heroStep)));
                });
                dots.forEach(function (dot) {
                    dot.addEventListener('click', () => showSlide(Number(dot.dataset.heroDot)));
                });
                setInterval(() => { if (!document.hidden) showSlide(current + 1); }, 6500);
            }

            // Popular Products category tabs
            const tabs = document.querySelectorAll('#sfProductTabs .nav-link');
            const items = document.querySelectorAll('#sfPopularGrid > [data-category]');
            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    tabs.forEach(function (other) {
                        other.classList.toggle('active', other === tab);
                        other.setAttribute('aria-pressed', other === tab ? 'true' : 'false');
                    });
                    let shown = 0;
                    items.forEach(function (item) {
                        const matches = tab.dataset.category === 'all' || item.dataset.category === tab.dataset.category;
                        item.hidden = !matches || shown >= 10;
                        if (!item.hidden) shown++;
                    });
                });
            });
        })();
    </script>
@endsection

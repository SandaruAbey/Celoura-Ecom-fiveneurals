@extends('layouts.home')

@section('content')
    @php
        $promosByGroup = \App\Models\StorefrontPromo::activeByGroup();
        $heroSide = $promosByGroup->get('hero_side')?->first();
        $heroSlides = $promosByGroup->get('hero_slide', collect());
        $smallBanners = $promosByGroup->get('small_banner', collect())->take(3);
        $popularSide = $promosByGroup->get('popular_side')?->first();
        $bigBanner = $promosByGroup->get('big_banner')?->first();

        $tabCategories = $products->pluck('category')->filter()->unique('id')->take(5);
        $rankedLists = [
            'Top Selling' => $popularProducts->take(3),
            'Trending Now' => $trendingProducts->take(3),
            'New Arrivals' => $products->take(3),
            'Top Rated' => $topRatedProducts->take(3),
        ];
    @endphp

    <main class="main" id="storeHome">
        <!-- 1. Category Icon Carousel (Desktop/Tablet) & Compact All-Visible Grid (Mobile) -->
        @if ($categories->isNotEmpty())
            <section class="category-area pt-30" aria-label="Shop by categories">
                <div class="container">
                    <div class="category-slider owl-carousel owl-theme d-none d-md-block" id="celouraCategorySlider">
                        @foreach ($categories as $category)
                            <div class="category-item">
                                <a href="{{ route('category.filter', $category->slug) }}" class="text-decoration-none">
                                    <div class="category-info">
                                        <div class="icon">
                                            @if ($category->icon_class)
                                                <i class="{{ $category->icon_class }}" aria-hidden="true"></i>
                                            @elseif ($category->icon)
                                                <img src="{{ asset('storage/icons/' . $category->icon) }}" alt="{{ $category->name }}" loading="lazy" />
                                            @else
                                                <i class="{{ \App\Support\CategoryIcons::fallbackForIndex($loop->index) }}" aria-hidden="true"></i>
                                            @endif
                                        </div>
                                        <div class="content">
                                            <h4>{{ $category->name }}</h4>
                                            <p>{{ $category->products_count ?? 0 }} {{ \Illuminate\Support\Str::plural('Item', $category->products_count ?? 0) }}</p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>

                    @php
                        $mobileCatLimit = 7;
                        $hasMoreMobileCats = $categories->count() > ($mobileCatLimit + 1);
                        $mobileVisibleCategories = $hasMoreMobileCats ? $categories->take($mobileCatLimit) : $categories;
                        $mobileHiddenCount = max(0, $categories->count() - $mobileVisibleCategories->count());
                    @endphp
                    <div class="mobile-category-grid d-md-none">
                        @foreach ($mobileVisibleCategories as $category)
                            <a href="{{ route('category.filter', $category->slug) }}" class="category-item mobile-cat-tile text-decoration-none">
                                <div class="category-info">
                                    <div class="icon">
                                        @if ($category->icon_class)
                                            <i class="{{ $category->icon_class }}" aria-hidden="true"></i>
                                        @elseif ($category->icon)
                                            <img src="{{ asset('storage/icons/' . $category->icon) }}" alt="{{ $category->name }}" loading="lazy" />
                                        @else
                                            <i class="{{ \App\Support\CategoryIcons::fallbackForIndex($loop->index) }}" aria-hidden="true"></i>
                                        @endif
                                    </div>
                                    <div class="content">
                                        <h4>{{ $category->name }}</h4>
                                        <p>{{ $category->products_count ?? 0 }} {{ \Illuminate\Support\Str::plural('Item', $category->products_count ?? 0) }}</p>
                                    </div>
                                </div>
                            </a>
                        @endforeach

                        @if ($hasMoreMobileCats)
                            <a href="{{ route('categories.frontend') }}" class="category-item mobile-cat-tile text-decoration-none" style="background: rgba(248, 43, 169, 0.08); border-color: rgba(248, 43, 169, 0.25);">
                                <div class="category-info">
                                    <div class="icon">
                                        <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i>
                                    </div>
                                    <div class="content">
                                        <h4 style="color: var(--theme-color);">See More</h4>
                                        <p>+{{ $mobileHiddenCount }} more</p>
                                    </div>
                                </div>
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <!-- 2. Hero Section (Left Side Banner + Main Hero Slider) -->
        <section class="hero-section hs-1 mt-30" aria-label="Featured promotions">
            <div class="container">
                <div class="row g-4">
                    @if ($heroSide)
                        <div class="col-lg-3 d-none d-md-block">
                            <div class="hero-banner">
                                <img src="{{ $heroSide->imageUrl() }}" alt="{{ $heroSide->title ?: 'Special Gift Box' }}">
                                <div class="banner-content">
                                    @if ($heroSide->badge_text)
                                        <p>{{ $heroSide->badge_text }}</p>
                                    @endif
                                    @if ($heroSide->title)
                                        <h3>{!! $heroSide->renderedTitleHtml() !!}</h3>
                                    @endif
                                    <a href="{{ $heroSide->link_url ?: route('search') }}" class="theme-btn">
                                        {{ $heroSide->button_text ?: 'Shop Now' }} <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="{{ $heroSide ? 'col-lg-9' : 'col-12' }}">
                        <div class="hero-slider owl-carousel owl-theme" id="celouraHeroSlider">
                            @forelse ($heroSlides as $slide)
                                <div class="hero-single" style="background-image: url('{{ $slide->imageUrl() }}');">
                                    <div class="hero-content">
                                        @if ($slide->badge_text)
                                            <h6 class="hero-sub-title">{{ $slide->badge_text }}</h6>
                                        @endif
                                        <h1 class="hero-title">{!! $slide->renderedTitleHtml() !!}</h1>
                                        @if ($slide->subtitle)
                                            <p>{{ $slide->subtitle }}</p>
                                        @endif
                                        <div class="hero-btn">
                                            <a href="{{ $slide->link_url ?: route('search') }}" class="theme-btn">
                                                {{ $slide->button_text ?: 'Shop Now' }} <i class="fa-solid fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="hero-single" style="background-image: url('{{ asset('assets/gifoy/img/hero/slider-1.jpg') }}');">
                                    <div class="hero-content">
                                        <h6 class="hero-sub-title">CelouraOnline Gift Boutique</h6>
                                        <h1 class="hero-title">Choose Perfect <span>Gifts</span> &amp; Fancy Items</h1>
                                        <p>Beauty, Style &amp; Everyday Luxury — handpicked gifts and women's accessories delivered to your door.</p>
                                        <div class="hero-btn">
                                            <a href="{{ route('search') }}" class="theme-btn">
                                                Shop Now <i class="fa-solid fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Feature Strip -->
        <section class="feature-area py-5" aria-label="Store highlights">
            <div class="container">
                <div class="feature-wrap">
                    <div class="row g-0">
                        <div class="col-6 col-md-6 col-lg-3">
                            <div class="feature-item">
                                <div class="feature-icon"><i class="fa-solid fa-truck-fast"></i></div>
                                <div class="feature-content">
                                    <h4>Fast Islandwide Delivery</h4>
                                    <p>Wrapped &amp; delivered with care</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-6 col-lg-3">
                            <div class="feature-item">
                                <div class="feature-icon"><i class="fa-solid fa-gift"></i></div>
                                <div class="feature-content">
                                    <h4>Curated Luxury Gifts</h4>
                                    <p>Fancy &amp; women's exclusives</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-6 col-lg-3">
                            <div class="feature-item">
                                <div class="feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
                                <div class="feature-content">
                                    <h4>Safe &amp; Easy Payment</h4>
                                    <p>Card, Bank Transfer &amp; COD</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-6 col-lg-3">
                            <div class="feature-item">
                                <div class="feature-icon"><i class="fa-solid fa-headset"></i></div>
                                <div class="feature-content">
                                    <h4>Friendly Support</h4>
                                    <p>Always here to help you gift</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. Trending Products Carousel -->
        @if ($trendingProducts->isNotEmpty() || $products->isNotEmpty())
            <section class="product-area pb-5" id="homeTrending" aria-label="Trending items">
                <div class="container">
                    <div class="site-heading-inline d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                        <h2 class="site-title mb-0">Trending <span>Items</span></h2>
                        <a href="{{ route('search', ['sort' => 'featured']) }}" class="fw-semibold text-decoration-none" style="color: var(--theme-color);">
                            View More <i class="fa-solid fa-angles-right ms-1"></i>
                        </a>
                    </div>
                    <div class="product-slider owl-carousel owl-theme" id="celouraTrendingSlider">
                        @foreach (($trendingProducts->isNotEmpty() ? $trendingProducts : $products->take(8)) as $tProduct)
                            <x-product-card :product="$tProduct" :config="$config" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <!-- 5. 3-Card Small Promo Banners (Configurable in Admin) -->
        @if ($smallBanners->isNotEmpty())
            <section class="small-banner pb-5" aria-label="Promotional collections">
                <div class="container">
                    <div class="row g-2 g-md-4">
                        @foreach ($smallBanners as $banner)
                            <div class="{{ $loop->last && ($loop->count % 2 === 1) ? 'col-12' : 'col-6' }} col-md-6 col-lg-4">
                                <div class="banner-item">
                                    <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title ?: 'Promotion' }}" loading="lazy">
                                    <div class="banner-content">
                                        @if ($banner->badge_text)
                                            <p>{{ $banner->badge_text }}</p>
                                        @endif
                                        @if ($banner->title)
                                            <h3>{!! $banner->renderedTitleHtml() !!}</h3>
                                        @endif
                                        <a href="{{ $banner->link_url ?: route('search') }}">
                                            {{ $banner->button_text ?: 'Shop Now' }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <!-- 6. Popular Items with Category Filter Tabs + Configurable Left Side Banner -->
        @if ($products->isNotEmpty())
            <section class="product-area pb-5" aria-label="Popular items">
                <div class="container">
                    <div class="row g-4">
                        @if ($popularSide)
                            <div class="col-lg-3">
                                <div class="popular-side-banner">
                                    <img src="{{ $popularSide->imageUrl() }}" alt="{{ $popularSide->title ?: 'Featured' }}" loading="lazy">
                                    <div class="banner-content">
                                        @if ($popularSide->badge_text)
                                            <span class="badge-pill">{{ $popularSide->badge_text }}</span>
                                        @endif
                                        @if ($popularSide->title)
                                            <h3>{!! $popularSide->renderedTitleHtml() !!}</h3>
                                        @endif
                                        @if ($popularSide->subtitle)
                                            <p>{{ $popularSide->subtitle }}</p>
                                        @endif
                                        <a href="{{ $popularSide->link_url ?: route('search') }}" class="theme-btn btn-sm">
                                            {{ $popularSide->button_text ?: 'Shop Now' }} <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="{{ $popularSide ? 'col-lg-9' : 'col-12' }}">
                            <div class="site-heading-inline item-tab d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                                <h2 class="site-title mb-0">Popular <span>Items</span></h2>
                                <ul class="nav nav-pills" id="sfProductTabs" role="tablist">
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

                            <div class="row g-3" id="sfPopularGrid">
                                @foreach ($products as $product)
                                    <div class="col-6 col-md-4 col-lg-3" data-category="{{ $product->category_id }}" @if ($loop->index >= 8) hidden @endif>
                                        <x-product-card :product="$product" :config="$config" />
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <!-- 7. Mid-Page Wide Big Promo Banner (Configurable in Admin) -->
        @if ($bigBanner)
            <section class="big-banner pb-5" aria-label="Featured mega offer">
                <div class="container">
                    <div class="big-banner-wrap" style="background-image: url('{{ $bigBanner->imageUrl() }}');">
                        <div class="big-banner-content">
                            @if ($bigBanner->badge_text)
                                <span class="promo-tag">{{ $bigBanner->badge_text }}</span>
                            @endif
                            @if ($bigBanner->title)
                                <h2>{!! $bigBanner->renderedTitleHtml() !!}</h2>
                            @endif
                            @if ($bigBanner->subtitle)
                                <p>{{ $bigBanner->subtitle }}</p>
                            @endif
                            <a href="{{ $bigBanner->link_url ?: route('search') }}" class="theme-btn">
                                {{ $bigBanner->button_text ?: 'Shop Now' }} <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <!-- 8. Deals Of The Day -->
        @if ($deals->isNotEmpty())
            <section class="deal-area pb-5" id="sfDealsSection" aria-label="Deals of the day">
                <div class="container">
                    <div class="site-heading-inline d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                        <h2 class="site-title mb-0">Deals Of The <span>Day</span></h2>
                        <a href="{{ route('search', ['deals' => 1]) }}" class="fw-semibold text-decoration-none" style="color: var(--theme-color);">
                            All Deals <i class="fa-solid fa-angles-right ms-1"></i>
                        </a>
                    </div>
                    <div class="row g-3">
                        @foreach ($deals as $deal)
                            <div class="col-6 col-md-4 col-lg-3">
                                <x-deal-card :product="$deal" :config="$config" />
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <!-- 9. Admin Collections -->
        @foreach ($productLists as $productList)
            @if ($productList->products->isNotEmpty())
                <section class="product-area pb-5">
                    <div class="container">
                        <div class="site-heading-inline mb-4">
                            <h2 class="site-title mb-0">{{ $productList->name }}</h2>
                        </div>
                        <div class="row g-3">
                            @foreach ($productList->products as $product)
                                <div class="col-6 col-md-4 col-lg-3">
                                    <x-product-card :product="$product" :config="$config" />
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
        @endforeach

        <!-- 10. 4-Column Ranked Lists -->
        @if ($products->isNotEmpty())
            <section class="product-list pb-5">
                <div class="container">
                    <div class="row g-4">
                        @foreach ($rankedLists as $listTitle => $listProducts)
                            @if ($listProducts->isNotEmpty())
                                <div class="col-12 col-md-6 col-lg-3">
                                    <div class="product-list-box">
                                        <h3 class="product-list-title h5 fw-bold mb-3">{{ $listTitle }}</h3>
                                        <div class="d-flex flex-column gap-3">
                                            @foreach ($listProducts as $product)
                                                <x-product-row :product="$product" :config="$config" />
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </main>

    @include('layouts.partials.deal-countdown-script')
    @include('layouts.partials.shop-scripts')
@endsection

@push('scripts')
    <script>
        (function () {
            const home = document.getElementById('storeHome');
            const trending = document.getElementById('homeTrending');
            if (trending) {
                const originalPosition = document.createComment('Trending products');
                trending.before(originalPosition);
                const phone = window.matchMedia('(max-width: 767.98px)');
                function arrangeProducts() {
                    if (phone.matches) {
                        const categories = home.querySelector('.category-area');
                        if (categories) categories.after(trending);
                        else home.prepend(trending);
                    } else {
                        originalPosition.after(trending);
                    }
                }
                arrangeProducts();
                phone.addEventListener('change', arrangeProducts);
            }
            if (window.jQuery && jQuery.fn.owlCarousel) {
                jQuery('#celouraCategorySlider').owlCarousel({
                    loop: false,
                    margin: 16,
                    nav: true,
                    navElement: 'button type="button"',
                    dots: false,
                    navText: ['', ''],
                    responsive: {
                        0: { items: 2, margin: 10 },
                        600: { items: 3, margin: 12 },
                        768: { items: 3 },
                        992: { items: 4 },
                        1200: { items: 5 }
                    }
                });

                jQuery('#celouraHeroSlider').owlCarousel({
                    loop: jQuery('#celouraHeroSlider .hero-single').length > 1,
                    nav: true,
                    navElement: 'button type="button"',
                    dots: true,
                    items: 1,
                    autoplay: true,
                    autoplayTimeout: 6000,
                    autoplayHoverPause: true,
                    navText: ['', '']
                });

                jQuery('#celouraTrendingSlider').owlCarousel({
                    loop: false,
                    margin: 18,
                    nav: true,
                    navElement: 'button type="button"',
                    dots: false,
                    navText: ['', ''],
                    responsive: {
                        0: { items: 2, margin: 12 },
                        768: { items: 3 },
                        1200: { items: 4 }
                    }
                });
                document.querySelectorAll('.owl-carousel').forEach(function (slider) {
                    slider.querySelector('.owl-prev')?.setAttribute('aria-label', 'Previous slide');
                    slider.querySelector('.owl-next')?.setAttribute('aria-label', 'Next slide');
                });
            }

            // Popular Items category tabs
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
                        item.hidden = !matches || shown >= 8;
                        if (!item.hidden) shown++;
                    });
                });
            });
        })();
    </script>
@endpush

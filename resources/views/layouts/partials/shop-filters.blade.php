@php
    $selectedCategories = $selectedCategories ?? [];
    $hasActiveFilters = $hasActiveFilters ?? false;
    $priceFrom = max($minPrice, min($maxPrice, (int) floor((float) (is_numeric(request('min_price')) ? request('min_price') : $minPrice))));
    $priceTo = max($minPrice, min($maxPrice, (int) ceil((float) (is_numeric(request('max_price')) ? request('max_price') : $maxPrice))));
    $priceSpan = max(1, $maxPrice - $minPrice);
    $fillPercent = ($priceTo - $minPrice) / $priceSpan;
    $symbol = money()->currency()->symbol;
    $currency = $symbol . (preg_match('/^[A-Za-z]/', $symbol) ? ' ' : '');
    $stockFilter = request('stock_filter');
    $extraCategories = $categories->slice(5);
    $showAllCategories = $extraCategories->contains(fn ($category) => in_array($category->name, $selectedCategories));
    $moreLabel = 'Show ' . $extraCategories->count() . ' more';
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

<div class="offcanvas-lg offcanvas-start sf-filters" tabindex="-1" id="sfFilters" aria-labelledby="sfFiltersLabel">
    <div class="offcanvas-header d-lg-none border-bottom">
        <h5 class="offcanvas-title" id="sfFiltersLabel">Filter Products</h5>
        <button class="btn-close" type="button" data-bs-dismiss="offcanvas" data-bs-target="#sfFilters" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-block p-3 p-lg-0">
        <form id="filterForm" method="GET" action="{{ route('search') }}">
            @foreach (['q', 'qmobile', 'deals', 'sort', 'show'] as $carried)
                @if (is_string(request($carried)) && request($carried) !== '')
                    <input type="hidden" name="{{ $carried }}" value="{{ request($carried) }}">
                @endif
            @endforeach

            <!-- Category Widget -->
            <div class="sidebar-widget widget-category-2 mb-30">
                <h5 class="section-title style-1 mb-25">Category</h5>
                <ul class="sf-cat-rows @if ($showAllCategories) is-expanded @endif">
                    @foreach ($categories as $category)
                        <li>
                            <label class="sf-cat-row">
                                <input class="category-filter" type="checkbox" name="categories[]" value="{{ $category->name }}"
                                    data-auto-submit @checked(in_array($category->name, $selectedCategories))>
                                <span class="sf-cat-row-icon" style="color: var(--theme-color);">
                                    @if ($category->icon_class)
                                        <i class="{{ $category->icon_class }}" aria-hidden="true"></i>
                                    @elseif ($category->icon)
                                        <img src="{{ asset('storage/icons/' . $category->icon) }}" alt="" loading="lazy" />
                                    @else
                                        <i class="{{ \App\Support\CategoryIcons::fallbackForIndex($loop->index) }}" aria-hidden="true"></i>
                                    @endif
                                </span>
                                <span class="sf-cat-row-name">{{ $category->name }}</span>
                                <span class="count">{{ $category->products_count ?? 0 }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
                @if ($extraCategories->isNotEmpty())
                    <button class="sf-cat-more" id="sfCatMore" type="button" data-more-label="{{ $moreLabel }}"
                        aria-expanded="{{ $showAllCategories ? 'true' : 'false' }}">
                        <i class="fi-rs-plus-small"></i><span>{{ $showAllCategories ? 'Show less' : $moreLabel }}</span>
                    </button>
                @endif
            </div>

            <!-- Fill by Price & Stock Widget -->
            <div class="sidebar-widget price_range range mb-30">
                <h5 class="section-title style-1 mb-25">Fill by price</h5>

                <div class="sf-range" id="sfPriceRange" style="--sf-range-fill: {{ $fillPercent }}">
                    <input class="sf-range-input" type="range" id="minPriceSlider" name="min_price" min="{{ $minPrice }}" max="{{ $maxPrice }}"
                        value="{{ $priceFrom }}" aria-label="Minimum price">
                    <input class="sf-range-input" type="range" id="maxPriceSlider" name="max_price" min="{{ $minPrice }}" max="{{ $maxPrice }}"
                        value="{{ $priceTo }}" aria-label="Maximum price">
                </div>

                <div class="sf-range-values">
                    <label>From: <strong>{{ $currency }}<input type="number" id="minPriceInput" min="{{ $minPrice }}" max="{{ $maxPrice }}" value="{{ $priceFrom }}" aria-label="Minimum price"></strong></label>
                    <label>To: <strong>{{ $currency }}<input type="number" id="maxPriceInput" min="{{ $minPrice }}" max="{{ $maxPrice }}" value="{{ $priceTo }}" aria-label="Maximum price"></strong></label>
                </div>

                <fieldset class="sf-filter-group">
                    <legend>Availability</legend>
                    <label class="sf-check">
                        <input class="stock-filter" type="radio" name="stock_filter" value="instock" data-auto-submit @checked($stockFilter === 'instock')>
                        <span>In Stock ({{ $stockCounts['instock'] ?? 0 }})</span>
                    </label>
                    <label class="sf-check">
                        <input class="stock-filter" type="radio" name="stock_filter" value="outofstock" data-auto-submit @checked($stockFilter === 'outofstock')>
                        <span>Out Of Stock ({{ $stockCounts['outofstock'] ?? 0 }})</span>
                    </label>
                    <label class="sf-check">
                        <input class="stock-filter" type="radio" name="stock_filter" value="" data-auto-submit @checked(! $stockFilter)>
                        <span>All Products</span>
                    </label>
                </fieldset>

                <div class="sf-filter-buttons d-none d-lg-flex">
                    <button class="btn btn-sm btn-default" type="submit"><i class="fi-rs-filter mr-5"></i> Filter</button>
                    @if ($hasActiveFilters)
                        <a class="sf-filter-clear" href="{{ route('search') }}">Clear all</a>
                    @endif
                </div>
            </div>

            <div class="sf-filter-bar">
                <a class="sf-filter-bar-clear" href="{{ route('search') }}">Clear</a>
                <button class="sf-filter-bar-apply" type="submit">Apply Filters</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var btn = document.getElementById('sfCatMore');
        if (!btn || btn.dataset.bound) return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', function () {
            var widget = btn.closest('.widget-category-2');
            var list = widget ? widget.querySelector('.sf-cat-rows') : null;
            if (!list) return;
            var expanded = list.classList.toggle('is-expanded');
            btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            var label = btn.querySelector('span');
            var icon = btn.querySelector('i');
            if (label) {
                label.textContent = expanded ? 'Show less' : (btn.dataset.moreLabel || 'Show more');
            }
            if (icon) {
                icon.className = expanded ? 'fi-rs-minus-small' : 'fi-rs-plus-small';
            }
        });
    })();
</script>

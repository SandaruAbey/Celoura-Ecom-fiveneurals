@extends('layouts.home')

@section('content')
    @unless ($product->isOnStore())
        <div class="sf-staff-note" role="status">This product is hidden. Only staff can open this page.</div>
    @endunless
    @php
        $symbol = money()->currency()->symbol;
        $currency = $symbol . (preg_match('/^[A-Za-z]/', $symbol) ? ' ' : '');

        $variants = $product->has_variants
            ? $product->variants->where('is_active', true)
                ->sortBy(fn ($variant) => $variant->options->map(fn ($option) => str_pad($option->position, 6, '0', STR_PAD_LEFT).str_pad($option->id, 10, '0', STR_PAD_LEFT))->implode('-'))
                ->values()
            : collect();
        $optionGroups = $variants->flatMap->options->unique('id')->sortBy([['position', 'asc'], ['id', 'asc']])
            ->groupBy('variation_id')->sortKeys()
            ->map(fn ($options) => ['name' => $options->first()->variation?->name, 'options' => $options->values()]);
        $default = $variants->firstWhere('is_default', true);
        $chosen = $default?->canBeBought() ? $default : ($variants->first(fn ($variant) => $variant->canBeBought()) ?? $default ?? $variants->first());

        $fullPrice = money()->price($chosen ? $chosen->price : $product->price);
        $nowPrice = money()->price($chosen ? $chosen->sellingPrice() : $product->sellingPrice());
        $hasDiscount = $nowPrice < $fullPrice;
        $discountPercent = $hasDiscount ? round(($fullPrice - $nowPrice) / $fullPrice * 100) : 0;
        $sellingPrice = number_format($nowPrice, 2);
        $stockLeft = $chosen ? ($chosen->is_active ? $chosen->stock : 0) : ($product->is_stock_available ? (int) $product->available_qty : 0);
        $inStock = $product->has_variants ? $variants->contains(fn ($variant) => $variant->canBeBought()) : $stockLeft > 0;
        $chosenInStock = $stockLeft > 0;
        $galleryImages = collect();
        if ($product->image) {
            $galleryImages->push(asset('storage/products/' . $product->image));
        }
        foreach ($product->images as $image) {
            $galleryImages->push(asset('storage/products/sub-images/' . $image->image_path));
        }
        foreach ($variants as $variant) {
            $variantImgUrl = $variant->imageUrl();
            if ($variantImgUrl && ! $galleryImages->contains($variantImgUrl)) {
                $galleryImages->push($variantImgUrl);
            }
        }
        $hasPhotos = $galleryImages->isNotEmpty();
        if (! $hasPhotos) {
            $galleryImages->push(asset('assets/img/no-product.png'));
        }

        $imageIndexMap = $galleryImages->flip();
        $variantData = $variants->map(fn ($variant) => [
            'id' => $variant->id,
            'key' => $variant->option_key,
            'price' => money()->price($variant->price),
            'now' => money()->price($variant->sellingPrice()),
            'stock' => $variant->stock,
            'imageIndex' => ($variantImgUrl = $variant->imageUrl()) ? $imageIndexMap->get($variantImgUrl) : null,
        ])->values();
        $canBuy = ! auth()->check() || auth()->user()->hasRole('user');

        $reviewsOn = (bool) $setting?->customer_reviews;
        $averageRating = $product->reviews->avg('rating') ?? 0;
        $totalReviews = $product->reviews->count();
        $hasDescription = filled($product->description);

        $trail = [];
        if ($product->category) {
            $trail[$product->category->name] = $product->category->is_active ? route('category.filter', $product->category->slug) : null;
        }
        $trail[$product->name] = null;
    @endphp

    <main class="main" id="productDetail">
        @include('layouts.partials.page-crumbs', ['trail' => $trail])

        <div class="container mb-30 mt-30">
            <div class="row flex-row-reverse">
                <div class="col-xl-9 col-lg-9">
                    <div class="product-detail accordion-detail">
                        <div class="row mb-40 g-4">
                            <!-- Product Gallery -->
                            <div class="col-md-6 col-sm-12">
                                <div class="sf-gallery" id="sfGallery">
                                    <div class="sf-gallery-main @if ($hasPhotos) can-zoom @endif">
                                        @if ($hasPhotos)
                                            <span class="sf-gallery-hint" aria-hidden="true"><i class="fi-rs-search"></i></span>
                                        @endif
                                        <div class="sf-gallery-track" id="sfGalleryTrack">
                                            @foreach ($galleryImages as $imageUrl)
                                                <figure class="sf-gallery-slide">
                                                    <img src="{{ $imageUrl }}" alt="{{ $product->name }}" @if (! $loop->first) loading="lazy" @endif />
                                                </figure>
                                            @endforeach
                                        </div>
                                        @if ($hasPhotos)
                                            <div class="sf-gallery-lens" id="sfGalleryLens" aria-hidden="true"></div>
                                        @endif
                                    </div>

                                    @if ($galleryImages->count() > 1)
                                        <div class="sf-gallery-thumbs">
                                            @if ($galleryImages->count() > 4)
                                                <button class="btn btn-sm btn-outline-secondary px-2" type="button" data-gallery-step="-1" aria-label="Previous image"><i class="fi-rs-arrow-small-left"></i></button>
                                            @endif
                                            <div class="sf-gallery-thumb-track" id="sfGalleryThumbs">
                                                @foreach ($galleryImages as $imageUrl)
                                                    <button class="sf-gallery-thumb @if ($loop->first) is-active @endif" type="button" data-gallery-index="{{ $loop->index }}"
                                                        aria-label="Show image {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif>
                                                        <img src="{{ $imageUrl }}" alt="" loading="lazy" />
                                                    </button>
                                                @endforeach
                                            </div>
                                            @if ($galleryImages->count() > 4)
                                                <button class="btn btn-sm btn-outline-secondary px-2" type="button" data-gallery-step="1" aria-label="Next image"><i class="fi-rs-arrow-small-right"></i></button>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Product Info -->
                            <div class="col-md-6 col-sm-12">
                                <div class="detail-info">
                                    @if (! $chosenInStock)
                                        <span class="stock-status out-stock" data-detail-status>Out of Stock</span>
                                    @elseif ($hasDiscount)
                                        <span class="stock-status out-stock" data-detail-status>Sale Off</span>
                                    @else
                                        <span class="stock-status in-stock" data-detail-status>In Stock</span>
                                    @endif

                                    <h1 class="title-detail fs-2 mt-10 mb-15">{{ $product->name }}</h1>

                                    @if ($reviewsOn)
                                        <div class="product-detail-rating mb-15">
                                            <a class="d-inline-flex align-items-center gap-2 text-decoration-none" href="#reviews" data-open-tab="reviews">
                                                <x-rating :value="$averageRating" />
                                                <span class="font-small text-muted">({{ $totalReviews }} {{ $totalReviews === 1 ? 'review' : 'reviews' }})</span>
                                            </a>
                                        </div>
                                    @endif

                                    <div class="clearfix product-price-cover mb-20" aria-live="polite">
                                        <div class="product-price primary-color float-left d-flex align-items-center gap-3 flex-wrap">
                                            <span class="current-price text-brand fs-2 fw-800">
                                                <small>{{ $symbol }}</small><span data-detail-now>{{ $sellingPrice }}</span>
                                            </span>
                                            <span data-detail-saving @unless ($hasDiscount) hidden @endunless>
                                                <span class="save-price font-md color3 d-block" data-detail-off>{{ $discountPercent }}% Off</span>
                                                <span class="old-price font-md" data-detail-was>{{ number_format($fullPrice, 2) }}</span>
                                            </span>
                                        </div>
                                    </div>

                                    @if ($hasDescription)
                                        <div class="short-desc mb-25">
                                            <p class="font-md text-muted">{{ Str::limit($product->description, 200) }}</p>
                                        </div>
                                    @endif

                                    <form id="sfBuyForm" action="{{ route('cart.add-single-page', $product->id) }}" method="post" data-cart-action>
                                        @csrf

                                        @foreach ($optionGroups as $groupId => $group)
                                            <div class="sf-detail-options" role="radiogroup" aria-labelledby="sfOption{{ $groupId }}">
                                                <strong id="sfOption{{ $groupId }}">{{ $group['name'] }}:</strong>
                                                <div class="sf-detail-chips">
                                                    @foreach ($group['options'] as $option)
                                                        <label class="sf-detail-chip">
                                                            <input type="radio" name="option[{{ $groupId }}]" value="{{ $option->id }}" data-option-group="{{ $groupId }}"
                                                                @checked($chosen?->options->contains('id', $option->id))>
                                                            <span>
                                                                @if ($option->color_code)
                                                                    <span class="sf-color-swatch" style="background: {{ $option->color_code }};" aria-hidden="true"></span>
                                                                @endif
                                                                {{ $option->name }}
                                                            </span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach

                                        @if ($chosen)
                                            <input type="hidden" name="variant_id" value="{{ $chosen->id }}" id="sfVariantId">
                                            <script type="application/json" id="sfVariants">@json($variantData)</script>
                                        @endif

                                        <div class="detail-extralink d-flex align-items-center gap-3 flex-wrap mb-25" id="sfBuyRow" data-unit-price="{{ $nowPrice }}"
                                            data-unit-was="{{ $hasDiscount ? $fullPrice : '' }}" data-currency="{{ $currency }}">
                                            @if ($product->is_sell_as_a_single_item)
                                                <input type="hidden" name="qty" value="1">
                                            @else
                                                <div class="sf-qty">
                                                    <input type="number" id="quantity" name="qty" value="1" min="1" max="{{ max(1, $stockLeft) }}" aria-label="Quantity" @disabled(! $inStock)>
                                                    <button class="sf-qty-btn is-up" type="button" data-qty-step="1" aria-label="Increase quantity"><i class="fi-rs-angle-small-up"></i></button>
                                                    <button class="sf-qty-btn is-down" type="button" data-qty-step="-1" aria-label="Decrease quantity"><i class="fi-rs-angle-small-down"></i></button>
                                                </div>
                                            @endif

                                            <div class="product-extra-link2 d-flex align-items-center gap-2 flex-wrap">
                                                @if (! $inStock)
                                                    <button class="button button-add-to-cart opacity-50" type="button" disabled>Out of Stock</button>
                                                @elseif (! $canBuy)
                                                    <button class="button button-add-to-cart opacity-50" type="button" disabled>Customer accounts only</button>
                                                @else
                                                    <button class="button button-add-to-cart" type="submit" data-buy-button @disabled(! $chosenInStock)>
                                                        <i class="fi-rs-shopping-cart mr-5"></i><span data-buy-label>{{ $chosenInStock ? 'Add to cart' : 'Out of stock' }}</span><span data-buy-total hidden></span>
                                                    </button>
                                                    <button class="button button-buy-now" type="submit" name="buy_now" value="1" data-buy-now-button @disabled(! $chosenInStock)>
                                                        <i class="fa-solid fa-bolt me-1" aria-hidden="true"></i>Buy Now
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        @if ($product->is_sell_as_a_single_item)
                                            <p class="font-xs text-muted mb-20">This product can only be sold as a single item.</p>
                                        @endif
                                    </form>

                                    <div class="font-xs border-top pt-20">
                                        <ul class="d-flex flex-column gap-2">
                                            @if ($product->category)
                                                <li>Category:
                                                    @if ($product->category->is_active)
                                                        <a class="text-brand fw-700" href="{{ route('category.filter', $product->category->slug) }}">{{ $product->category->name }}</a>
                                                    @else
                                                        <span class="text-brand fw-700">{{ $product->category->name }}</span>
                                                    @endif
                                                </li>
                                            @endif
                                            <li>Stock: <span class="text-brand fw-700" data-detail-stock>{{ $stockLeft > 0 ? $stockLeft . ' Items In Stock' : 'Out of Stock' }}</span></li>
                                            <li class="text-muted"><i class="fi-rs-shield-check text-brand mr-5"></i>Secure Checkout &bull; Fast Delivery</li>
                                        </ul>

                                        @php
                                            $shareUrl = route('product.show', $product->id);
                                            $shareText = $product->name . ' — ' . brand()->siteName();
                                        @endphp
                                        <div class="sf-share-row mt-15 pt-15 border-top" data-share-url="{{ $shareUrl }}" data-share-title="{{ $product->name }}" data-share-text="{{ $shareText }}">
                                            <span class="sf-share-label"><i class="fa-solid fa-share-nodes me-1" aria-hidden="true"></i>Share:</span>
                                            <div class="sf-share-btns">
                                                <a class="sf-share-btn is-whatsapp" href="https://wa.me/?text={{ urlencode($shareText . ' ' . $shareUrl) }}" target="_blank" rel="noopener noreferrer" title="Share on WhatsApp" aria-label="Share on WhatsApp">
                                                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                                </a>
                                                <a class="sf-share-btn is-facebook" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}" target="_blank" rel="noopener noreferrer" title="Share on Facebook" aria-label="Share on Facebook">
                                                    <i class="fa-brands fa-facebook-f" aria-hidden="true"></i>
                                                </a>
                                                <a class="sf-share-btn is-twitter" href="https://twitter.com/intent/tweet?text={{ urlencode($shareText) }}&url={{ urlencode($shareUrl) }}" target="_blank" rel="noopener noreferrer" title="Share on X" aria-label="Share on X">
                                                    <i class="fa-brands fa-x-twitter" aria-hidden="true"></i>
                                                </a>
                                                <button type="button" class="sf-share-btn is-copy" id="sfCopyProductLink" title="Copy product link" aria-label="Copy product link">
                                                    <i class="fa-regular fa-copy" aria-hidden="true"></i>
                                                </button>
                                                <button type="button" class="sf-share-btn is-native" id="sfNativeShare" title="Share product" aria-label="Share product" hidden>
                                                    <i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Description & Reviews Tabs -->
                        <div class="product-info">
                            @include('layouts.partials.product-tabs')
                        </div>

                        <!-- Related Products -->
                        @if ($relatedItems->isNotEmpty())
                            <div class="row mt-50">
                                <div class="col-12">
                                    <h3 class="section-title style-1 mb-25">Related products</h3>
                                </div>
                                <div class="col-12">
                                    <div class="row g-3">
                                        @foreach ($relatedItems as $relatedItem)
                                            <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                                                <x-product-card :product="$relatedItem" :config="$config" variant="compact" />
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Left Sidebar -->
                <aside class="col-xl-3 col-lg-3 primary-sidebar sticky-sidebar">
                    @include('layouts.partials.shop-filters')
                    @include('layouts.partials.shop-side-extras')
                </aside>
            </div>
        </div>

        <!-- Sticky Mobile Buy Bar -->
        @if ($inStock && $canBuy)
            <div class="sf-buy-bar d-lg-none" id="sfBuyBar" hidden>
                <div class="sf-buy-bar-price">
                    <span class="sf-buy-bar-was" data-buy-bar-was @unless ($hasDiscount) hidden @endunless>{{ number_format($fullPrice, 2) }}</span>
                    <span class="sf-buy-bar-now" data-buy-bar-now>{{ $currency }}{{ $sellingPrice }}</span>
                </div>
                @unless ($product->is_sell_as_a_single_item)
                    <div class="sf-buy-bar-qty">
                        <button type="button" data-qty-step="-1" aria-label="Decrease quantity">-</button>
                        <output id="sfBuyBarQty">1</output>
                        <button type="button" data-qty-step="1" aria-label="Increase quantity">+</button>
                    </div>
                @endunless
                <button class="sf-buy-bar-add" type="submit" form="sfBuyForm" data-buy-button @disabled(! $chosenInStock)><span data-buy-label>{{ $chosenInStock ? 'Add to cart' : 'Out of stock' }}</span></button>
            </div>
        @endif
    </main>

    @auth
        <div class="modal fade" id="editReviewModal" tabindex="-1" aria-labelledby="editReviewModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editReviewModalLabel">Edit your review</h5>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="editReviewForm" method="POST" data-review-form>
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            <x-star-input id="editRatingInput" />
                            <label class="visually-hidden" for="editComment">Your review</label>
                            <textarea class="form-control" id="editComment" name="comment" rows="5" maxlength="1000" required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-sm btn-outline-danger" type="button" id="sfDeleteReview">Delete review</button>
                            <button class="btn btn-sm" type="submit">Update review</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <form id="deleteReviewForm" method="POST" hidden>
            @csrf
            @method('DELETE')
        </form>
    @endauth

    @include('layouts.partials.shop-scripts')

    <script>
        (function () {
            const track = document.getElementById('sfGalleryTrack');
            const thumbs = Array.from(document.querySelectorAll('[data-gallery-index]'));
            const thumbTrack = document.getElementById('sfGalleryThumbs');
            const slides = Array.from(track.children);
            let current = 0;

            const markThumb = function (index) {
                if (index === current && thumbs[index]?.classList.contains('is-active')) return;
                current = index;
                thumbs.forEach(function (thumb, i) {
                    thumb.classList.toggle('is-active', i === index);
                    if (i === index) {
                        thumb.setAttribute('aria-current', 'true');
                        if (thumbTrack) {
                            const left = thumb.offsetLeft - thumbTrack.offsetLeft;
                            if (left < thumbTrack.scrollLeft || left + thumb.offsetWidth > thumbTrack.scrollLeft + thumbTrack.clientWidth) {
                                thumbTrack.scrollTo({ left: left, behavior: 'smooth' });
                            }
                        }
                    } else {
                        thumb.removeAttribute('aria-current');
                    }
                });
            };
            const goTo = function (index) {
                const target = (index + slides.length) % slides.length;
                track.scrollTo({ left: track.clientWidth * target, behavior: 'smooth' });
                markThumb(target);
            };
            thumbs.forEach((thumb, index) => thumb.addEventListener('click', () => goTo(index)));
            document.querySelectorAll('[data-gallery-step]').forEach((arrow) => arrow.addEventListener('click', () => goTo(current + Number(arrow.dataset.galleryStep))));
            let settle;
            track.addEventListener('scroll', function () {
                clearTimeout(settle);
                settle = setTimeout(() => markThumb(Math.round(track.scrollLeft / track.clientWidth)), 120);
            }, { passive: true });

            // Hover zoom
            const main = document.querySelector('.sf-gallery-main.can-zoom');
            const lens = document.getElementById('sfGalleryLens');
            if (main && lens && window.matchMedia('(hover: hover)').matches) {
                let zoomSize = 0;
                const showAt = function (event) {
                    const box = main.getBoundingClientRect();
                    const x = Math.min(1, Math.max(0, (event.clientX - box.left) / box.width));
                    const y = Math.min(1, Math.max(0, (event.clientY - box.top) / box.height));
                    lens.style.backgroundPosition = -(zoomSize - box.width) * x + 'px ' + -(zoomSize - box.height) * y + 'px';
                };
                main.addEventListener('mouseenter', function (event) {
                    const image = slides[current].querySelector('img');
                    const box = main.getBoundingClientRect();
                    zoomSize = Math.max(image.naturalWidth, box.width * 2);
                    lens.style.backgroundImage = 'url("' + image.currentSrc + '")';
                    lens.style.backgroundSize = zoomSize + 'px';
                    lens.classList.add('is-on');
                    showAt(event);
                });
                main.addEventListener('mousemove', showAt);
                main.addEventListener('mouseleave', () => lens.classList.remove('is-on'));
            }

            // Quantity & price sync
            const quantity = document.getElementById('quantity');
            const barQuantity = document.getElementById('sfBuyBarQty');
            const buyRowData = document.getElementById('sfBuyRow')?.dataset ?? {};
            const money = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const times = (price, count) => money.format(Math.round(Number(price) * 100) * count / 100);
            const buyTotal = document.querySelector('[data-buy-total]');
            const barNow = document.querySelector('[data-buy-bar-now]');
            const barWas = document.querySelector('[data-buy-bar-was]');
            const showTotal = function (count) {
                if (!buyRowData.unitPrice) return;
                const total = (buyRowData.currency || '') + times(buyRowData.unitPrice, count);
                if (buyTotal) {
                    buyTotal.hidden = count < 2;
                    buyTotal.textContent = ' · ' + total;
                }
                if (barNow) barNow.textContent = total;
                if (barWas) {
                    barWas.hidden = !buyRowData.unitWas;
                    barWas.textContent = buyRowData.unitWas ? times(buyRowData.unitWas, count) : '';
                }
            };
            const setQuantity = function (value) {
                if (!quantity) return;
                const highest = Number(quantity.max) || 1;
                const next = Math.min(highest, Math.max(1, Math.floor(Number(value)) || 1));
                quantity.value = next;
                if (barQuantity) barQuantity.textContent = next;
                showTotal(next);
            };
            document.querySelectorAll('[data-qty-step]').forEach((button) => {
                button.addEventListener('click', function () {
                    if (quantity && !quantity.disabled) setQuantity(Number(quantity.value) + Number(button.dataset.qtyStep));
                });
            });
            quantity?.addEventListener('change', () => setQuantity(quantity.value));
            quantity?.addEventListener('input', function () {
                const typed = Math.floor(Number(quantity.value));
                if (typed >= 1) showTotal(Math.min(Number(quantity.max) || 1, typed));
            });

            // Variant selector
            const variantData = document.getElementById('sfVariants');
            if (variantData) {
                const variants = JSON.parse(variantData.textContent);
                const byKey = Object.fromEntries(variants.map((v) => [v.key, v]));
                const radios = Array.from(document.querySelectorAll('[data-option-group]'));
                const variantField = document.getElementById('sfVariantId');
                const keyOf = (ids) => ids.map(Number).sort((a, b) => a - b).join('-');
                const picked = function () {
                    const choice = {};
                    radios.forEach((r) => { if (r.checked) choice[r.dataset.optionGroup] = r.value; });
                    return choice;
                };
                const statusBadge = document.querySelector('[data-detail-status]');
                const show = function (userChanged) {
                    const choice = picked();
                    const variant = byKey[keyOf(Object.values(choice))];
                    const left = variant ? variant.stock : 0;
                    const onSale = variant && variant.now < variant.price;
                    if (variant) {
                        variantField.value = variant.id;
                        document.querySelector('[data-detail-now]').textContent = money.format(variant.now);
                        document.querySelector('[data-detail-was]').textContent = money.format(variant.price);
                        document.querySelector('[data-detail-off]').textContent = Math.round((variant.price - variant.now) / variant.price * 100) + '% Off';
                        buyRowData.unitPrice = variant.now;
                        buyRowData.unitWas = onSale ? variant.price : '';
                        if (variant.imageIndex !== null && variant.imageIndex !== undefined) {
                            goTo(variant.imageIndex);
                        } else if (userChanged) {
                            goTo(0);
                        }
                    }
                    document.querySelector('[data-detail-saving]').hidden = !onSale;
                    document.querySelector('[data-detail-stock]').textContent = left > 0 ? left + ' Items In Stock' : (variant ? 'Out of Stock' : 'Not available in this combination');
                    statusBadge.textContent = left < 1 ? 'Out of Stock' : (onSale ? 'Sale Off' : 'In Stock');
                    statusBadge.className = 'stock-status ' + (left < 1 || onSale ? 'out-stock' : 'in-stock');
                    document.querySelectorAll('[data-buy-button]').forEach(function (button) {
                        button.disabled = left < 1;
                        button.querySelector('[data-buy-label]').textContent = left > 0 ? 'Add to cart' : (variant ? 'Out of stock' : 'Not available');
                    });
                    document.querySelectorAll('[data-buy-now-button]').forEach(function (button) {
                        button.disabled = left < 1;
                    });
                    if (quantity) {
                        quantity.max = Math.max(1, left);
                        setQuantity(quantity.value);
                        if (left < 1 && buyTotal) buyTotal.hidden = true;
                    }
                    radios.forEach(function (radio) {
                        const trial = Object.assign({}, choice, { [radio.dataset.optionGroup]: radio.value });
                        const match = byKey[keyOf(Object.values(trial))];
                        radio.closest('.sf-detail-chip').classList.toggle('is-unavailable', !match || match.stock < 1);
                    });
                };
                radios.forEach((radio) => radio.addEventListener('change', () => show(true)));
                show(false);
            }

            // Product share buttons (Copy link + Native mobile share)
            const shareRow = document.querySelector('.sf-share-row');
            const copyBtn = document.getElementById('sfCopyProductLink');
            const nativeBtn = document.getElementById('sfNativeShare');
            if (shareRow) {
                const url = shareRow.dataset.shareUrl || window.location.href;
                const title = shareRow.dataset.shareTitle || document.title;
                const text = shareRow.dataset.shareText || title;

                if (nativeBtn && typeof navigator.share === 'function') {
                    nativeBtn.hidden = false;
                    nativeBtn.addEventListener('click', () => {
                        navigator.share({ title: title, text: text, url: url }).catch(() => {});
                    });
                }

                copyBtn?.addEventListener('click', async () => {
                    try {
                        if (navigator.clipboard && window.isSecureContext) {
                            await navigator.clipboard.writeText(url);
                        } else {
                            const temp = document.createElement('input');
                            temp.value = url;
                            document.body.appendChild(temp);
                            temp.select();
                            document.execCommand('copy');
                            temp.remove();
                        }
                        if (window.sfCart?.showToast) {
                            window.sfCart.showToast('Product link copied to clipboard!', true);
                        }
                    } catch (e) {}
                });
            }

            // Sticky phone buy bar
            const bar = document.getElementById('sfBuyBar');
            const buyRow = document.getElementById('sfBuyRow');
            const narrow = window.matchMedia('(max-width: 991.98px)');
            if (bar && buyRow && 'IntersectionObserver' in window) {
                let rowPassed = false;
                const update = function () {
                    const show = narrow.matches && rowPassed;
                    bar.hidden = !show;
                    document.body.classList.toggle('sf-buy-bar-on', show);
                };
                new IntersectionObserver(function (entries) {
                    rowPassed = !entries[0].isIntersecting && entries[0].boundingClientRect.bottom < 0;
                    update();
                }).observe(buyRow);
                window.addEventListener('resize', update);
            }

            // Product tabs & Reviews
            const tabs = Array.from(document.querySelectorAll('[data-tab]'));
            const panels = Array.from(document.querySelectorAll('[data-tab-panel]'));
            const openTab = function (name, focus) {
                const tab = tabs.find((item) => item.dataset.tab === name);
                if (!tab) return false;
                tabs.forEach((item) => {
                    item.classList.toggle('is-active', item === tab);
                    item.classList.toggle('active', item === tab);
                    item.setAttribute('aria-selected', item === tab ? 'true' : 'false');
                    item.tabIndex = item === tab ? 0 : -1;
                });
                panels.forEach((panel) => { panel.hidden = panel.dataset.tabPanel !== name; });
                if (focus) tab.focus();
                return true;
            };
            tabs.forEach((tab) => tab.addEventListener('click', () => openTab(tab.dataset.tab)));
            const showReviews = function () {
                if (openTab('reviews')) document.getElementById('sfProductTabs')?.scrollIntoView({ behavior: 'smooth' });
            };
            document.querySelectorAll('[data-open-tab]').forEach((link) => {
                link.addEventListener('click', function (e) { e.preventDefault(); showReviews(); });
            });
            const remember = 'sfOpenReviews';
            document.querySelectorAll('[data-review-form]').forEach((form) => {
                form.addEventListener('submit', () => { try { sessionStorage.setItem(remember, location.pathname); } catch (e) {} });
            });
            let returning = false;
            try { returning = sessionStorage.getItem(remember) === location.pathname; sessionStorage.removeItem(remember); } catch (e) {}
            if (location.hash === '#reviews' || returning || document.querySelector('.sf-review-error')) showReviews();

            // Edit / Delete review modal
            const editModal = document.getElementById('editReviewModal');
            document.querySelectorAll('[data-edit-review]').forEach(function (button) {
                button.addEventListener('click', function () {
                    document.getElementById('editReviewForm').action = button.dataset.editReview;
                    document.getElementById('deleteReviewForm').action = button.dataset.editReview;
                    document.getElementById('editComment').value = button.dataset.comment;
                    document.getElementById('editReviewForm').elements.rating.value = button.dataset.rating;
                    bootstrap.Modal.getOrCreateInstance(editModal).show();
                });
            });
            document.getElementById('sfDeleteReview')?.addEventListener('click', function () {
                if (confirm('Are you sure you want to delete your review? This action cannot be undone.')) {
                    document.getElementById('deleteReviewForm').submit();
                }
            });
        })();
    </script>
@endsection

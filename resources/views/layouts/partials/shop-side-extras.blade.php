@if (isset($newProducts) && $newProducts->isNotEmpty())
    <div class="sidebar-widget product-sidebar mb-30 p-25 bg-grey border-radius-10">
        <h5 class="section-title style-1 mb-25">New products</h5>
        @foreach ($newProducts as $newProduct)
            <div class="single-post clearfix">
                <div class="image">
                    <a href="{{ route('product.show', $newProduct->id) }}">
                        <img src="{{ $newProduct->image ? asset('storage/products/' . $newProduct->image) : asset('assets/img/no-product.png') }}" alt="{{ $newProduct->name }}" loading="lazy" />
                    </a>
                </div>
                <div class="content pt-5">
                    <h6><a href="{{ route('product.show', $newProduct->id) }}">{{ Str::limit($newProduct->name, 34) }}</a></h6>
                    <p class="price mb-0 mt-5 text-brand fw-700">{{ money()->show($newProduct->sellingPrice()) }}</p>
                    <x-rating :value="$newProduct->reviews_avg_rating" />
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="banner-img mb-lg-0 d-lg-block d-none">
    <img src="{{ asset('assets/nest/imgs/banner/banner-11.png') }}" alt="Fresh Organic Picks" loading="lazy" />
    <div class="banner-text">
        <span>Fresh Picks</span>
        <h4>
            Save more <br />
            on <span class="text-brand">Vendra</span><br />
            Essentials
        </h4>
        <a href="{{ route('search') }}" class="btn btn-xs mt-10">Shop Now <i class="fi-rs-arrow-small-right"></i></a>
    </div>
</div>

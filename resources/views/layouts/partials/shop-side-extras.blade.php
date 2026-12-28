@php
    $sidePromo = \App\Models\StorefrontPromo::activeByGroup()->get('popular_side')?->first();
@endphp

@if (isset($newProducts) && $newProducts->isNotEmpty())
    <div class="sidebar-widget product-sidebar mb-4">
        <h5 class="section-title mb-3">New Arrivals</h5>
        <div class="d-flex flex-column gap-3">
            @foreach ($newProducts as $newProduct)
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('product.show', $newProduct->id) }}" class="flex-shrink-0 rounded-3 overflow-hidden d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; background: #FEEDF7; padding: 6px;">
                        <img src="{{ $newProduct->image ? asset('storage/products/' . $newProduct->image) : asset('assets/img/no-product.png') }}" alt="{{ $newProduct->name }}" style="width: 100%; height: 100%; object-fit: contain;" loading="lazy" />
                    </a>
                    <div class="min-w-0">
                        <h6 class="mb-1" style="font-size: 13.5px; font-weight: 600;">
                            <a href="{{ route('product.show', $newProduct->id) }}" class="text-decoration-none" style="color: #160E4B;">{{ Str::limit($newProduct->name, 34) }}</a>
                        </h6>
                        <p class="mb-0 fw-semibold" style="font-size: 13px; color: #F82BA9;">{{ money()->show($newProduct->sellingPrice()) }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

@if ($sidePromo)
    <div class="popular-side-banner d-none d-lg-block mt-3" style="min-height: 340px;">
        <img src="{{ $sidePromo->imageUrl() }}" alt="{{ $sidePromo->title ?: 'CelouraOnline Specials' }}" style="min-height: 340px;" loading="lazy" />
        <div class="banner-content">
            @if ($sidePromo->badge_text)
                <span class="badge-pill">{{ $sidePromo->badge_text }}</span>
            @endif
            @if ($sidePromo->title)
                <h3 style="font-size: 20px;">{!! $sidePromo->renderedTitleHtml() !!}</h3>
            @endif
            @if ($sidePromo->subtitle)
                <p>{{ $sidePromo->subtitle }}</p>
            @endif
            <a href="{{ $sidePromo->link_url ?: route('search') }}" class="theme-btn btn-sm">
                {{ $sidePromo->button_text ?: 'Shop Now' }} <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </div>
@endif

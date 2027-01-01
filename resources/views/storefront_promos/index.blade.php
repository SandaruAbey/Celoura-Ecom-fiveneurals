@push('title')
    Storefront Promos & Banners
@endpush

@push('styles')
    <style>
        .pv-canvas {
            background: #ffffff;
            border: 1px solid #E5E7EB;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 24px;
        }
        .pv-section-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            gap: 10px;
        }
        .pv-section-label h2 {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #6B7280;
            margin: 0;
        }
        .pv-slot {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            border: 2px solid transparent;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            background-size: cover;
            background-position: center;
        }
        .pv-slot:hover {
            border-color: #F82BA9;
            box-shadow: 0 10px 26px rgba(248, 43, 169, 0.16);
        }
        .pv-slot.is-hidden {
            opacity: 0.55;
            filter: grayscale(0.45);
        }
        .pv-toolbar {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 5;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .pv-size-pill {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 5;
            background: rgba(22, 14, 75, 0.78);
            color: #ffffff;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 9px;
            border-radius: 999px;
            backdrop-filter: blur(4px);
        }
        .pv-hero-side {
            min-height: 320px;
            height: 100%;
            display: flex;
            align-items: flex-end;
            padding: 20px;
        }
        .pv-hero-side::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(255,255,255,0) 45%, rgba(255,255,255,0.72) 100%);
        }
        .pv-hero-main {
            min-height: 320px;
            padding: 44px 36px;
            display: flex;
            align-items: center;
        }
        .pv-hero-main::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(255,245,251,0.78) 0%, rgba(255,245,251,0.3) 52%, rgba(255,255,255,0) 100%);
        }
        .pv-small-card {
            min-height: 195px;
            padding: 22px;
            display: flex;
            align-items: center;
        }
        .pv-small-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(255,255,255,0.88) 0%, rgba(255,255,255,0.5) 58%, rgba(255,255,255,0.05) 100%);
        }
        .pv-popular-side {
            min-height: 300px;
            height: 100%;
            padding: 20px;
            display: flex;
            align-items: flex-end;
        }
        .pv-popular-side::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(22,14,75,0.08) 40%, rgba(22,14,75,0.8) 100%);
        }
        .pv-big-banner {
            min-height: 230px;
            padding: 42px 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .pv-big-banner::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(22, 14, 75, 0.56);
        }
        .pv-content {
            position: relative;
            z-index: 2;
        }
        .pv-pink-pill {
            display: inline-block;
            background: #F82BA9;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 3px 10px;
            border-radius: 999px;
            margin-bottom: 8px;
        }
        .pv-pink-btn {
            display: inline-block;
            background: #F82BA9;
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 8px;
        }
        .pv-title-dark {
            color: #160E4B;
            font-weight: 800;
            line-height: 1.22;
        }
        .pv-title-dark span {
            color: #F82BA9;
        }
        .pv-title-light {
            color: #ffffff;
            font-weight: 800;
            line-height: 1.22;
        }
        .pv-title-light span {
            color: #FF8AD3;
        }
        .pv-wireframe-box {
            border: 1.5px dashed #D1D5DB;
            border-radius: 14px;
            background: #F9FAFB;
            padding: 18px;
            height: 100%;
        }
        .pv-wire-card {
            background: #ffffff;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            height: 112px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9CA3AF;
            font-size: 12px;
        }
    </style>
@endpush

@php
    $canUpdate = auth()->user()->can('update_storefront_promo_management');
    $canDelete = auth()->user()->can('delete_storefront_promo_management');
    $heroSide = $promosByGroup->get('hero_side', collect())->first();
    $smallBanners = $promosByGroup->get('small_banner', collect());
    $popularSide = $promosByGroup->get('popular_side', collect())->first();
    $bigBanner = $promosByGroup->get('big_banner', collect())->first();
    $megaMenu = $promosByGroup->get('mega_menu', collect())->first();
    $allPromos = $promosByGroup->flatten()->concat($heroSlides->items());
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Storefront Promos &amp; Banners</h1>
                <p class="adm-page-sub">Visual preview matching your live CelouraOnline layout. Click <strong>Edit</strong> on any banner to change its text, link, or image.</p>
            </div>
            <div class="adm-page-actions d-flex gap-2 flex-wrap">
                <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-secondary">
                    <i class="bx bx-link-external me-1"></i>View Live Store
                </a>
                @can('create_storefront_promo_management')
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addHeroSlideModal">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Add Hero Slide
                    </button>
                @endcan
            </div>
        </header>

        @if ($errors->any())
            <div class="alert alert-danger mb-3">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 1. HERO SECTION (3-col Left Banner + 9-col Right Main Slider) --}}
        <section class="pv-canvas" aria-label="Hero section preview">
            <div class="pv-section-label">
                <h2><i class="bx bx-layout me-1"></i>1. Homepage Hero Section (Left Side Banner + Main Slider)</h2>
                <span class="badge bg-label-primary">Top of Homepage</span>
            </div>
            <div class="row g-3">
                @if ($heroSide)
                    <div class="col-lg-3">
                        <div class="pv-slot pv-hero-side {{ $heroSide->is_active ? '' : 'is-hidden' }}" style="background-image: url('{{ $heroSide->imageUrl() }}');">
                            <span class="pv-size-pill">{{ $heroSide->recommended_width }}×{{ $heroSide->recommended_height }}</span>
                            <div class="pv-toolbar">
                                @unless($heroSide->is_active)<span class="badge bg-secondary">Hidden</span>@endunless
                                @if ($canUpdate)
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editPromoModal-{{ $heroSide->id }}">
                                        <i class="bx bx-edit-alt me-1"></i>Edit
                                    </button>
                                @endif
                            </div>
                            <div class="pv-content">
                                @if ($heroSide->badge_text)
                                    <div style="color: #F82BA9; font-weight: 700; font-size: 11px; letter-spacing: 0.12em; text-transform: uppercase;">{{ $heroSide->badge_text }}</div>
                                @endif
                                <div class="pv-title-dark my-1" style="font-size: 18px;">{!! $heroSide->renderedTitleHtml() !!}</div>
                                <span class="pv-pink-btn mt-1">{{ $heroSide->button_text ?: 'Shop Now' }} &rarr;</span>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="{{ $heroSide ? 'col-lg-9' : 'col-12' }}">
                    @if ($heroSlides->isNotEmpty())
                        <ul class="nav nav-pills mb-2 gap-1" id="heroSlidePreviewTabs" role="tablist">
                            @foreach ($heroSlides as $idx => $slide)
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link py-1 px-3 small {{ $idx === 0 ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#heroSlidePane-{{ $slide->id }}" type="button" role="tab">
                                        Slide {{ $heroSlides->firstItem() + $idx }}@unless($slide->is_active) (Hidden) @endunless
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                        <div class="tab-content">
                            @foreach ($heroSlides as $idx => $slide)
                                <div class="tab-pane fade {{ $idx === 0 ? 'show active' : '' }}" id="heroSlidePane-{{ $slide->id }}" role="tabpanel">
                                    <div class="pv-slot pv-hero-main {{ $slide->is_active ? '' : 'is-hidden' }}" style="background-image: url('{{ $slide->imageUrl() }}');">
                                        <span class="pv-size-pill">{{ $slide->label }} · {{ $slide->recommended_width }}×{{ $slide->recommended_height }}</span>
                                        <div class="pv-toolbar">
                                            @unless($slide->is_active)<span class="badge bg-secondary">Hidden</span>@endunless
                                            @if ($canUpdate)
                                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editPromoModal-{{ $slide->id }}">
                                                    <i class="bx bx-edit-alt me-1"></i>Edit
                                                </button>
                                            @endif
                                            @if ($canDelete && $slide->isCustomSlide())
                                                <form method="POST" action="{{ route('storefront-promos.destroy', $slide) }}" onsubmit="return confirm('Delete this custom slide?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete slide"><i class="bx bx-trash"></i></button>
                                                </form>
                                            @endif
                                        </div>
                                        <div class="pv-content" style="max-width: 440px;">
                                            @if ($slide->badge_text)
                                                <div style="color: #F82BA9; font-weight: 700; font-size: 11.5px; letter-spacing: 0.14em; text-transform: uppercase;">{{ $slide->badge_text }}</div>
                                            @endif
                                            <div class="pv-title-dark my-2" style="font-size: 28px;">{!! $slide->renderedTitleHtml() !!}</div>
                                            @if ($slide->subtitle)
                                                <p class="small text-muted mb-3">{{ $slide->subtitle }}</p>
                                            @endif
                                            <span class="pv-pink-btn">{{ $slide->button_text ?: 'Shop Now' }} &rarr;</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        {{ $heroSlides->links('pagination::bootstrap-5') }}
                    @endif
                </div>
            </div>
        </section>

        {{-- 2. 3-CARD PROMO ROW --}}
        @if ($smallBanners->isNotEmpty())
            <section class="pv-canvas" aria-label="3-card promo row preview">
                <div class="pv-section-label">
                    <h2><i class="bx bx-columns me-1"></i>2. 3-Card Promo Row (Below Trending Items)</h2>
                    <span class="badge bg-label-info">3 Side-by-Side Cards</span>
                </div>
                <div class="row g-3">
                    @foreach ($smallBanners as $banner)
                        <div class="col-md-4">
                            <div class="pv-slot pv-small-card {{ $banner->is_active ? '' : 'is-hidden' }}" style="background-image: url('{{ $banner->imageUrl() }}');">
                                <span class="pv-size-pill">{{ $banner->recommended_width }}×{{ $banner->recommended_height }}</span>
                                <div class="pv-toolbar">
                                    @unless($banner->is_active)<span class="badge bg-secondary">Hidden</span>@endunless
                                    @if ($canUpdate)
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editPromoModal-{{ $banner->id }}">
                                            <i class="bx bx-edit-alt me-1"></i>Edit
                                        </button>
                                    @endif
                                </div>
                                <div class="pv-content" style="max-width: 74%;">
                                    @if ($banner->badge_text)
                                        <span class="pv-pink-pill">{{ $banner->badge_text }}</span>
                                    @endif
                                    <div class="pv-title-dark mb-2" style="font-size: 16px;">{!! $banner->renderedTitleHtml() !!}</div>
                                    <span class="small fw-bold text-uppercase" style="color: #160E4B; border-bottom: 2px solid #160E4B;">{{ $banner->button_text ?: 'Shop Now' }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 3. POPULAR ITEMS SIDE BANNER --}}
        @if ($popularSide)
            <section class="pv-canvas" aria-label="Popular items side banner preview">
                <div class="pv-section-label">
                    <h2><i class="bx bx-sidebar me-1"></i>3. Popular Items Section (Left Vertical Banner + Product Grid)</h2>
                </div>
                <div class="row g-3">
                    <div class="col-lg-3">
                        <div class="pv-slot pv-popular-side {{ $popularSide->is_active ? '' : 'is-hidden' }}" style="background-image: url('{{ $popularSide->imageUrl() }}');">
                            <span class="pv-size-pill">{{ $popularSide->recommended_width }}×{{ $popularSide->recommended_height }}</span>
                            <div class="pv-toolbar">
                                @unless($popularSide->is_active)<span class="badge bg-secondary">Hidden</span>@endunless
                                @if ($canUpdate)
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editPromoModal-{{ $popularSide->id }}">
                                        <i class="bx bx-edit-alt me-1"></i>Edit
                                    </button>
                                @endif
                            </div>
                            <div class="pv-content">
                                @if ($popularSide->badge_text)
                                    <span class="pv-pink-pill">{{ $popularSide->badge_text }}</span>
                                @endif
                                <div class="pv-title-light mb-1" style="font-size: 18px;">{!! $popularSide->renderedTitleHtml() !!}</div>
                                @if ($popularSide->subtitle)
                                    <p class="small mb-2" style="color: rgba(255,255,255,0.85);">{{ $popularSide->subtitle }}</p>
                                @endif
                                <span class="pv-pink-btn">{{ $popularSide->button_text ?: 'Shop Now' }} &rarr;</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-9">
                        <div class="pv-wireframe-box">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="fw-bold small text-muted">Popular Items Product Grid (Live Products)</span>
                                <span class="badge bg-light text-muted">Category Filter Tabs</span>
                            </div>
                            <div class="row g-2">
                                @for ($i = 1; $i <= 8; $i++)
                                    <div class="col-6 col-md-3">
                                        <div class="pv-wire-card">Product {{ $i }}</div>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- 4. MID-PAGE WIDE PROMO BANNER --}}
        @if ($bigBanner)
            <section class="pv-canvas" aria-label="Mid-page wide banner preview">
                <div class="pv-section-label">
                    <h2><i class="bx bx-rectangle me-1"></i>4. Mid-Page Full-Width Promo Banner</h2>
                    <span class="badge bg-label-warning">Full Width</span>
                </div>
                <div class="pv-slot pv-big-banner {{ $bigBanner->is_active ? '' : 'is-hidden' }}" style="background-image: url('{{ $bigBanner->imageUrl() }}');">
                    <span class="pv-size-pill">{{ $bigBanner->recommended_width }}×{{ $bigBanner->recommended_height }}</span>
                    <div class="pv-toolbar">
                        @unless($bigBanner->is_active)<span class="badge bg-secondary">Hidden</span>@endunless
                        @if ($canUpdate)
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editPromoModal-{{ $bigBanner->id }}">
                                <i class="bx bx-edit-alt me-1"></i>Edit
                            </button>
                        @endif
                    </div>
                    <div class="pv-content" style="max-width: 560px;">
                        @if ($bigBanner->badge_text)
                            <span class="pv-pink-pill">{{ $bigBanner->badge_text }}</span>
                        @endif
                        <div class="pv-title-light my-2" style="font-size: 28px;">{!! $bigBanner->renderedTitleHtml() !!}</div>
                        @if ($bigBanner->subtitle)
                            <p class="small mb-3" style="color: rgba(255,255,255,0.9);">{{ $bigBanner->subtitle }}</p>
                        @endif
                        <span class="pv-pink-btn">{{ $bigBanner->button_text ?: 'Shop Now' }} &rarr;</span>
                    </div>
                </div>
            </section>
        @endif

        {{-- 5. HEADER MEGA-MENU DROPDOWN BANNER --}}
        @if ($megaMenu)
            <section class="pv-canvas" aria-label="Header mega menu banner preview">
                <div class="pv-section-label">
                    <h2><i class="bx bx-menu me-1"></i>5. Header "All Categories" Dropdown Banner</h2>
                </div>
                <div class="row g-3 align-items-center">
                    <div class="col-lg-8">
                        <div class="pv-wireframe-box">
                            <span class="fw-bold small text-muted d-block mb-2">All Categories Mega Menu Links</span>
                            <div class="row g-2">
                                @for ($i = 1; $i <= 6; $i++)
                                    <div class="col-4"><div class="pv-wire-card" style="height: 44px;">Category {{ $i }}</div></div>
                                @endfor
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="pv-slot {{ $megaMenu->is_active ? '' : 'is-hidden' }}" style="min-height: 180px; background-image: url('{{ $megaMenu->imageUrl() }}');">
                            <span class="pv-size-pill">{{ $megaMenu->recommended_width }}×{{ $megaMenu->recommended_height }}</span>
                            <div class="pv-toolbar">
                                @unless($megaMenu->is_active)<span class="badge bg-secondary">Hidden</span>@endunless
                                @if ($canUpdate)
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editPromoModal-{{ $megaMenu->id }}">
                                        <i class="bx bx-edit-alt me-1"></i>Edit
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </div>

    {{-- Edit Modals for every Promo Slot --}}
    @if ($canUpdate)
        @foreach ($allPromos as $promo)
            <div class="modal fade" id="editPromoModal-{{ $promo->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <form class="modal-content" method="POST" action="{{ route('storefront-promos.update', $promo) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <div>
                                <h2 class="modal-title h5 mb-0">Edit: {{ $promo->label }}</h2>
                                <span class="small text-muted">{{ $promo->dimensionsHint() }}</span>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3 rounded overflow-hidden border bg-light" style="height: 170px;">
                                <img src="{{ $promo->imageUrl() }}" alt="{{ $promo->label }}" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Badge / Tagline</label>
                                    <input type="text" name="badge_text" class="form-control" value="{{ $promo->badge_text }}" maxlength="80">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Highlight Word (Pink)</label>
                                    <input type="text" name="highlight_text" class="form-control" value="{{ $promo->highlight_text }}" maxlength="80" placeholder="Optional word in heading">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Heading / Title</label>
                                    <input type="text" name="title" class="form-control" value="{{ $promo->title }}" maxlength="160">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Subtitle / Description</label>
                                    <input type="text" name="subtitle" class="form-control" value="{{ $promo->subtitle }}" maxlength="255">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Button Text</label>
                                    <input type="text" name="button_text" class="form-control" value="{{ $promo->button_text }}" maxlength="60" placeholder="Shop Now">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Category / Quick Target</label>
                                    <select class="form-select js-promo-target-select" data-link-target="promoLink_{{ $promo->id }}">
                                        <option value="">Custom Link URL</option>
                                        <optgroup label="Store Pages">
                                            <option value="/search" @selected($promo->link_url === '/search')>All Products</option>
                                            <option value="/search?deals=1" @selected($promo->link_url === '/search?deals=1')>Hot Deals</option>
                                            <option value="/categories" @selected($promo->link_url === '/categories')>All Categories</option>
                                        </optgroup>
                                        @if ($categories->isNotEmpty())
                                            <optgroup label="Filter by Category">
                                                @foreach ($categories as $cat)
                                                    @php $catUrl = route('category.filter', $cat->slug, false); @endphp
                                                    <option value="{{ $catUrl }}" @selected($promo->link_url === $catUrl)>{{ $cat->name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Link URL</label>
                                    <input type="text" id="promoLink_{{ $promo->id }}" name="link_url" class="form-control js-promo-link-input" value="{{ $promo->link_url }}" maxlength="255" placeholder="/search or /category/...">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Upload New Image</label>
                                    <input type="file" name="image" class="form-control js-promo-file" accept="image/jpeg,image/png,image/webp"
                                        data-min-w="{{ $promo->min_width }}" data-min-h="{{ $promo->min_height }}"
                                        data-max-w="{{ $promo->max_width }}" data-max-h="{{ $promo->max_height }}">
                                    <div class="form-text">{{ $promo->dimensionsHint() }}</div>
                                    <div class="small text-danger mt-1 js-dim-warn" hidden></div>
                                </div>
                                <div class="col-12 d-flex gap-4 align-items-center">
                                    <div class="form-check form-switch m-0">
                                        <input type="hidden" name="is_active" value="0">
                                        <input class="form-check-input" type="checkbox" id="active_{{ $promo->id }}" name="is_active" value="1" @checked($promo->is_active)>
                                        <label class="form-check-label" for="active_{{ $promo->id }}">Show on storefront</label>
                                    </div>
                                    @if ($promo->image)
                                        <div class="form-check m-0">
                                            <input class="form-check-input" type="checkbox" id="reset_{{ $promo->id }}" name="reset_image" value="1">
                                            <label class="form-check-label text-muted" for="reset_{{ $promo->id }}">Reset to default image</label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif

    @can('create_storefront_promo_management')
        <div class="modal fade" id="addHeroSlideModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('storefront-promos.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title h5 mb-0">Add Hero Slide</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-2">
                            <label class="form-label">Slide Label <span class="text-danger">*</span></label>
                            <input type="text" name="label" class="form-control" required maxlength="120" placeholder="e.g., Valentine Gift Slide">
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label">Badge / Tagline</label>
                                <input type="text" name="badge_text" class="form-control" maxlength="80" placeholder="Special Offer">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Highlight Word</label>
                                <input type="text" name="highlight_text" class="form-control" maxlength="80" placeholder="Gifts">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Heading <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required maxlength="160" placeholder="Choose Perfect Gifts From Us">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Subtitle</label>
                            <input type="text" name="subtitle" class="form-control" maxlength="255">
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label">Button Text</label>
                                <input type="text" name="button_text" class="form-control" maxlength="60" value="Shop Now">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Category / Quick Target</label>
                                <select class="form-select js-promo-target-select" data-link-target="addSlideLinkUrl">
                                    <option value="">Custom Link URL</option>
                                    <optgroup label="Store Pages">
                                        <option value="/search" selected>All Products</option>
                                        <option value="/search?deals=1">Hot Deals</option>
                                        <option value="/categories">All Categories</option>
                                    </optgroup>
                                    @if ($categories->isNotEmpty())
                                        <optgroup label="Filter by Category">
                                            @foreach ($categories as $cat)
                                                <option value="{{ route('category.filter', $cat->slug, false) }}">{{ $cat->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Link URL</label>
                                <input type="text" id="addSlideLinkUrl" name="link_url" class="form-control js-promo-link-input" maxlength="255" value="/search" placeholder="/search or /category/... or https://...">
                            </div>
                        </div>
                        <div>
                            <label class="form-label">Slide Image <span class="text-danger">*</span></label>
                            <input type="file" name="image" class="form-control js-promo-file" required accept="image/jpeg,image/png,image/webp"
                                data-min-w="700" data-min-h="300" data-max-w="2560" data-max-h="1600">
                            <div class="form-text">Recommended: 1200 × 520 px (Allowed: 700×300 to 2560×1600 px, max 4 MB).</div>
                            <div class="small text-danger mt-1 js-dim-warn" hidden></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Slide</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    <script>
        (function () {
            document.querySelectorAll('.js-promo-file').forEach(function (input) {
                input.addEventListener('change', function () {
                    const warn = input.parentElement.querySelector('.js-dim-warn');
                    if (warn) { warn.hidden = true; warn.textContent = ''; }
                    const file = input.files && input.files[0];
                    if (!file) return;
                    const minW = Number(input.dataset.minW || 0);
                    const minH = Number(input.dataset.minH || 0);
                    const maxW = Number(input.dataset.maxW || 99999);
                    const maxH = Number(input.dataset.maxH || 99999);
                    const img = new Image();
                    img.onload = function () {
                        if (img.width < minW || img.height < minH || img.width > maxW || img.height > maxH) {
                            if (warn) {
                                warn.textContent = `Selected image is ${img.width}×${img.height} px. Required: ${minW}×${minH} to ${maxW}×${maxH} px.`;
                                warn.hidden = false;
                            }
                        }
                        URL.revokeObjectURL(img.src);
                    };
                    img.src = URL.createObjectURL(file);
                });
            });

            document.querySelectorAll('.js-promo-target-select').forEach(function (select) {
                const input = document.getElementById(select.dataset.linkTarget);
                if (!input) return;

                select.addEventListener('change', function () {
                    if (select.value !== '') {
                        input.value = select.value;
                    } else {
                        input.focus();
                    }
                });

                input.addEventListener('input', function () {
                    const matched = Array.from(select.options).some(function (opt) {
                        return opt.value !== '' && opt.value === input.value.trim();
                    });
                    select.value = matched ? input.value.trim() : '';
                });
            });
        })();
    </script>
</x-app-layout>

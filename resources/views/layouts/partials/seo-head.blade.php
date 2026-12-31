@php
    $siteBrand = 'CelouraOnline';
    $displaySiteName = brand()->siteName();
    $brandTitle = stripos($displaySiteName, 'celoura') !== false ? $displaySiteName : "{$displaySiteName} | {$siteBrand}";

    $defaultTitle = "{$siteBrand} — Gift Shop, Fancy Items & Women's Everyday Luxury";
    $defaultDesc = "Shop curated gift boxes, fancy items, women's jewelry, handbags, beauty accessories, and occasion gifts online at {$siteBrand}. Beauty, Style & Everyday Luxury delivered to your door.";
    $defaultKeywords = "CelouraOnline, Celoura, online gift shop, fancy items, women's accessories, gift boxes, ladies handbags, jewelry, cosmetics, birthday gifts, anniversary gifts, everyday luxury";

    $seoTitle = trim($__env->yieldContent('seo_title', '')) ?: $defaultTitle;
    $seoDescription = trim($__env->yieldContent('seo_description', '')) ?: $defaultDesc;
    $seoKeywords = trim($__env->yieldContent('seo_keywords', '')) ?: $defaultKeywords;
    $seoCanonical = trim($__env->yieldContent('seo_canonical', '')) ?: url()->current();
    $seoImage = trim($__env->yieldContent('seo_image', '')) ?: asset('assets/img/branding/logo.png');
    $seoType = trim($__env->yieldContent('seo_type', '')) ?: 'website';

    $isPrivatePage = request()->is('cart*', 'my-orders*', 'my-profile*', 'order/success*', 'login', 'register', 'forgot-password*');
    $seoRobots = trim($__env->yieldContent('seo_robots', '')) ?: ($isPrivatePage ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1');

    // Auto-enrich SEO when viewing a single product or category page
    if (isset($product) && $product instanceof \App\Models\Product && request()->routeIs('product.show')) {
        $catName = $product->category?->name;
        $seoTitle = trim($__env->yieldContent('seo_title', '')) ?: ("Buy {$product->name} Online" . ($catName ? " — {$catName}" : '') . " | {$siteBrand}");
        $cleanDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) $product->description)));
        $seoDescription = trim($__env->yieldContent('seo_description', '')) ?: \Illuminate\Support\Str::limit($cleanDesc ?: "Order {$product->name} online at {$siteBrand}. Premium gift & fancy women's items with fast delivery.", 158);
        $seoKeywords = trim($__env->yieldContent('seo_keywords', '')) ?: implode(', ', array_filter([$product->name, $catName, $siteBrand, 'buy online', 'gift shop', 'fancy items', "women's accessories"]));
        $seoImage = $product->image ? asset('storage/products/' . $product->image) : $seoImage;
        $seoType = 'product';
    } elseif (isset($category) && $category instanceof \App\Models\Category && request()->routeIs('category.filter')) {
        $seoTitle = trim($__env->yieldContent('seo_title', '')) ?: ("{$category->name} — Gifts & Fancy Items | {$siteBrand}");
        $cleanDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) $category->description)));
        $seoDescription = trim($__env->yieldContent('seo_description', '')) ?: \Illuminate\Support\Str::limit($cleanDesc ?: "Explore {$category->name} at {$siteBrand}. Handpicked gifts, fancy items, and women's everyday luxury.", 158);
        $seoKeywords = trim($__env->yieldContent('seo_keywords', '')) ?: "{$category->name}, {$siteBrand}, gift shop, fancy items, women's gifts";
    }

    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'OnlineStore',
        'name' => $siteBrand,
        'alternateName' => $displaySiteName,
        'url' => url('/'),
        'logo' => asset('assets/img/branding/logo.png'),
        'description' => $defaultDesc,
        'sameAs' => array_values(array_filter([
            $config?->facebook_url ?? null,
            $config?->instagram_url ?? null,
            $config?->tiktok_url ?? null,
            $config?->youtube_url ?? null,
            $config?->twitter_url ?? null,
            $config?->linkedin_url ?? null,
        ])),
    ];

    $websiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => $siteBrand,
        'url' => url('/'),
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => route('search') . '?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ];
@endphp

<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}" />
<meta name="keywords" content="{{ $seoKeywords }}" />
<meta name="robots" content="{{ $seoRobots }}" />
<meta name="author" content="{{ $siteBrand }}" />
<link rel="canonical" href="{{ $seoCanonical }}" />

{{-- Open Graph --}}
<meta property="og:site_name" content="{{ $siteBrand }}" />
<meta property="og:type" content="{{ $seoType }}" />
<meta property="og:title" content="{{ $seoTitle }}" />
<meta property="og:description" content="{{ $seoDescription }}" />
<meta property="og:url" content="{{ $seoCanonical }}" />
<meta property="og:image" content="{{ $seoImage }}" />

{{-- Twitter Card --}}
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="{{ $seoTitle }}" />
<meta name="twitter:description" content="{{ $seoDescription }}" />
<meta name="twitter:image" content="{{ $seoImage }}" />

{{-- Structured Data (JSON-LD) --}}
<script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>

@if (isset($product) && $product instanceof \App\Models\Product && request()->routeIs('product.show'))
    @php
        $currencyCode = \App\Models\Currency::base()->code ?? 'LKR';
        $productSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'image' => array_values(array_filter([
                $product->image ? asset('storage/products/' . $product->image) : null,
            ])),
            'description' => trim(preg_replace('/\s+/', ' ', strip_tags((string) $product->description))) ?: $product->name,
            'sku' => 'CEL-' . $product->id,
            'brand' => [
                '@type' => 'Brand',
                'name' => $siteBrand,
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => route('product.show', $product->id),
                'priceCurrency' => $currencyCode,
                'price' => number_format($product->sellingPrice(), 2, '.', ''),
                'availability' => $product->is_stock_available
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
            ],
        ];
        $avgRating = round((float) ($product->average_rating ?? 0), 1);
        $reviewCount = (int) ($product->total_reviews ?? 0);
        if ($reviewCount > 0 && $avgRating > 0) {
            $productSchema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => $avgRating,
                'reviewCount' => $reviewCount,
            ];
        }

        $crumbs = [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ];
        if ($product->category) {
            $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $product->category->name, 'item' => route('category.filter', $product->category->slug)];
            $crumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $product->name, 'item' => route('product.show', $product->id)];
        } else {
            $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $product->name, 'item' => route('product.show', $product->id)];
        }
        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $crumbs,
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif

@stack('seo_extra')

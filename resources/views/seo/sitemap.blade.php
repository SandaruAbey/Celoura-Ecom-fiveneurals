<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    <url>
        <loc>{{ url('/') }}</loc>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc>{{ route('categories.frontend') }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc>{{ route('search') }}</loc>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc>{{ route('about') }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
    <url>
        <loc>{{ route('contact') }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
@foreach ($categories as $category)
    <url>
        <loc>{{ route('category.filter', $category->slug) }}</loc>
@if ($category->updated_at)
        <lastmod>{{ $category->updated_at->toAtomString() }}</lastmod>
@endif
        <changefreq>weekly</changefreq>
        <priority>0.85</priority>
    </url>
@endforeach
@foreach ($products as $product)
    <url>
        <loc>{{ route('product.show', $product->id) }}</loc>
@if ($product->updated_at)
        <lastmod>{{ $product->updated_at->toAtomString() }}</lastmod>
@endif
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
@if ($product->image)
        <image:image>
            <image:loc>{{ asset('storage/products/' . $product->image) }}</image:loc>
            <image:title>{{ $product->name }}</image:title>
        </image:image>
@endif
    </url>
@endforeach
</urlset>

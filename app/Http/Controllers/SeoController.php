<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderByDesc('updated_at')
            ->get(['slug', 'updated_at']);

        $products = Product::onStore()
            ->orderByDesc('updated_at')
            ->get(['id', 'name', 'image', 'updated_at']);

        $xml = view('seo.sitemap', [
            'categories' => $categories,
            'products' => $products,
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /dashboard',
            'Disallow: /cart',
            'Disallow: /my-orders',
            'Disallow: /my-profile',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /password',
            'Disallow: /profile',
            'Disallow: /users',
            'Disallow: /roles',
            'Disallow: /settings',
            'Disallow: /configurations',
            'Disallow: /superadmin',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductList;
use App\Models\ProductListItem;
use App\Models\RelatedProduct;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class CelouraDemoSeeder extends Seeder
{
    public function run(): void
    {
        $creatorId = User::orderBy('id')->value('id');

        $categoriesData = [
            [
                'name' => 'Gift Boxes',
                'slug' => 'gift-boxes',
                'icon_class' => 'fa-solid fa-gift',
                'description' => 'Hand-packed luxury gift boxes and surprise hampers for every celebration.',
            ],
            [
                'name' => 'Jewelry & Accessories',
                'slug' => 'jewelry-accessories',
                'icon_class' => 'fa-solid fa-gem',
                'description' => 'Elegant necklaces, earrings, bracelets, and women\'s everyday sparkle.',
            ],
            [
                'name' => "Women's Handbags",
                'slug' => 'womens-handbags',
                'icon_class' => 'fa-solid fa-bag-shopping',
                'description' => 'Stylish totes, crossbody bags, clutches, and fashion wallets.',
            ],
            [
                'name' => 'Beauty & Fragrances',
                'slug' => 'beauty-fragrances',
                'icon_class' => 'fa-solid fa-spray-can-sparkles',
                'description' => 'Signature perfumes, skincare hampers, and luxury beauty essentials.',
            ],
            [
                'name' => 'Occasion Gifts',
                'slug' => 'occasion-gifts',
                'icon_class' => 'fa-solid fa-champagne-glasses',
                'description' => 'Thoughtful gifts for birthdays, anniversaries, weddings, and bridal showers.',
            ],
            [
                'name' => 'Home & Living Gifts',
                'slug' => 'home-living-gifts',
                'icon_class' => 'fa-solid fa-house',
                'description' => 'Scented candles, decorative pieces, and aesthetic home accents.',
            ],
            [
                'name' => 'Personalised Gifts',
                'slug' => 'personalised-gifts',
                'icon_class' => 'fa-solid fa-heart',
                'description' => 'Custom keepsakes, engraved pieces, and heartfelt gift bundles.',
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'icon_class' => $cat['icon_class'],
                    'description' => $cat['description'],
                    'is_active' => true,
                    'created_by' => $creatorId,
                ]
            );
        }

        $productsData = [
            // Gift Boxes
            [
                'name' => 'Rose Quartz Luxury Gift Box',
                'category' => 'gift-boxes',
                'price' => 6800,
                'purchase_price' => 3900,
                'discount_price' => 5490,
                'deal_days' => 5,
                'qty' => 28,
                'img' => '01.png',
                'description' => 'A signature CelouraOnline satin-ribbon gift box filled with handpicked pampering essentials, rose-gold accents, and a custom greeting card.',
            ],
            [
                'name' => 'Blush Ribbon Surprise Hamper',
                'category' => 'gift-boxes',
                'price' => 8500,
                'purchase_price' => 4800,
                'discount_price' => 7200,
                'deal_days' => 4,
                'qty' => 18,
                'img' => '02.png',
                'description' => 'Curated pink-and-gold celebration hamper ideal for birthdays, best friends, and unforgettable surprises.',
            ],
            [
                'name' => 'Everyday Luxury Mini Gift Set',
                'category' => 'gift-boxes',
                'price' => 4200,
                'purchase_price' => 2300,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 35,
                'img' => '03.png',
                'description' => 'Compact, thoughtfully wrapped gift box featuring chic everyday accessories for her.',
            ],
            // Jewelry & Accessories
            [
                'name' => 'Aurelia Rose-Gold Pendant & Earring Set',
                'category' => 'jewelry-accessories',
                'price' => 5600,
                'purchase_price' => 2900,
                'discount_price' => 4650,
                'deal_days' => 6,
                'qty' => 24,
                'img' => '04.png',
                'description' => 'Tarnish-resistant rose-gold plated necklace and matching crystal stud earrings presented in a velvet keepsake box.',
            ],
            [
                'name' => 'Pearl Drop Elegance Bracelet',
                'category' => 'jewelry-accessories',
                'price' => 3400,
                'purchase_price' => 1700,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 40,
                'img' => '05.png',
                'description' => 'Delicate freshwater-style pearl charm bracelet with adjustable clasp for effortless everyday luxury.',
            ],
            [
                'name' => 'Velvet Travel Jewelry Organizer',
                'category' => 'jewelry-accessories',
                'price' => 3900,
                'purchase_price' => 2000,
                'discount_price' => 3290,
                'deal_days' => null,
                'qty' => 30,
                'img' => '06.png',
                'description' => 'Plush blush-pink zip jewelry case with ring rolls, necklace hooks, and mirror.',
            ],
            // Women's Handbags
            [
                'name' => 'Celoura Blush Quilted Crossbody Bag',
                'category' => 'womens-handbags',
                'price' => 9800,
                'purchase_price' => 5600,
                'discount_price' => 8450,
                'deal_days' => 7,
                'qty' => 15,
                'img' => '07.png',
                'description' => 'Structured vegan-leather quilted crossbody bag with gold chain strap and spacious interior pockets.',
            ],
            [
                'name' => 'Champagne Evening Pearl Clutch',
                'category' => 'womens-handbags',
                'price' => 7400,
                'purchase_price' => 4100,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 20,
                'img' => '08.png',
                'description' => 'Glamorous satin-finish party clutch adorned with faux pearl clasp for weddings and evenings out.',
            ],
            [
                'name' => 'Pastel Rose Everyday Tote',
                'category' => 'womens-handbags',
                'price' => 8900,
                'purchase_price' => 4900,
                'discount_price' => 7800,
                'deal_days' => null,
                'qty' => 22,
                'img' => '09.png',
                'description' => 'Lightweight office-to-weekend women\'s tote with matching mini pouch.',
            ],
            // Beauty & Fragrances
            [
                'name' => 'Velvet Peony Eau de Parfum Gift Set',
                'category' => 'beauty-fragrances',
                'price' => 7900,
                'purchase_price' => 4300,
                'discount_price' => 6750,
                'deal_days' => 3,
                'qty' => 26,
                'img' => '10.png',
                'description' => 'Long-lasting floral fragrance with notes of pink peony, white musk, and warm vanilla.',
            ],
            [
                'name' => 'Rose Glow Skincare & Gua Sha Box',
                'category' => 'beauty-fragrances',
                'price' => 6400,
                'purchase_price' => 3500,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 19,
                'img' => '11.png',
                'description' => 'Self-care beauty box featuring a rose-quartz facial roller, gua sha stone, and silk headband.',
            ],
            // Occasion Gifts
            [
                'name' => 'Forever Rose Glass Dome Gift',
                'category' => 'occasion-gifts',
                'price' => 5900,
                'purchase_price' => 3100,
                'discount_price' => 4990,
                'deal_days' => null,
                'qty' => 25,
                'img' => '12.png',
                'description' => 'Illuminated fairy-light enchanted rose under a crystal glass dome — a timeless anniversary & birthday gift.',
            ],
            [
                'name' => 'Birthday Celebration Deluxe Box',
                'category' => 'occasion-gifts',
                'price' => 7200,
                'purchase_price' => 4000,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 20,
                'img' => '13.png',
                'description' => 'Festive birthday gift bundle complete with scented candle, ceramic mug, silk scrunchie, and celebration card.',
            ],
            // Home & Living Gifts
            [
                'name' => 'Vanilla Blossom Ceramic Candle Duo',
                'category' => 'home-living-gifts',
                'price' => 4600,
                'purchase_price' => 2400,
                'discount_price' => 3950,
                'deal_days' => null,
                'qty' => 32,
                'img' => '14.png',
                'description' => 'Hand-poured soy wax scented candles in reusable pastel ceramic jars.',
            ],
            [
                'name' => 'Gold Trim Pastel Coffee Mug Set',
                'category' => 'home-living-gifts',
                'price' => 3800,
                'purchase_price' => 1950,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 36,
                'img' => '15.png',
                'description' => 'Aesthetic porcelain mug with matching lid and golden spoon in a gift-ready box.',
            ],
            // Personalised Gifts
            [
                'name' => 'Custom Monogram Satin Sleep & Spa Set',
                'category' => 'personalised-gifts',
                'price' => 6200,
                'purchase_price' => 3400,
                'discount_price' => 5250,
                'deal_days' => null,
                'qty' => 22,
                'img' => '16.png',
                'description' => 'Silky blush eye mask, scrunchies, and satin pouch personalised with her initial.',
            ],
            [
                'name' => 'Heart Locket Keepsake Gift Box',
                'category' => 'personalised-gifts',
                'price' => 5400,
                'purchase_price' => 2800,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 27,
                'img' => '17.png',
                'description' => 'Dainty gold-tone heart photo locket packaged inside a luxury pink ribbon box.',
            ],
        ];

        $createdProducts = [];
        foreach ($productsData as $item) {
            $storedImg = $this->copyTemplateProductImage($item['img']);

            $product = Product::updateOrCreate(
                ['name' => $item['name']],
                [
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'purchase_price' => $item['purchase_price'],
                    'discount_price' => $item['discount_price'],
                    'deal_ends_at' => $item['deal_days'] ? now()->addDays($item['deal_days']) : null,
                    'image' => $storedImg,
                    'is_active' => true,
                    'category_id' => $categories[$item['category']]->id,
                    'created_by' => $creatorId,
                    'is_stock_available' => true,
                    'available_qty' => $item['qty'],
                    'is_sell_as_a_single_item' => false,
                    'has_variants' => false,
                ]
            );

            $createdProducts[] = $product;
        }

        // Seed 2 curated homepage collections
        $collections = [
            'Best Selling Gifts' => array_slice($createdProducts, 0, 4),
            "Women's Everyday Luxury" => array_slice($createdProducts, 4, 4),
        ];

        $pos = 1;
        foreach ($collections as $listName => $listProducts) {
            $list = ProductList::firstOrCreate(
                ['name' => $listName],
                ['is_active' => true, 'position' => $pos++]
            );
            $itemPos = 1;
            foreach ($listProducts as $p) {
                ProductListItem::firstOrCreate(
                    [
                        'product_lists_id' => $list->id,
                        'product_id' => $p->id,
                    ],
                    ['position' => $itemPos++]
                );
            }
        }

        // Seed Related Products (link each product to 3 neighbors)
        $total = count($createdProducts);
        foreach ($createdProducts as $index => $product) {
            for ($offset = 1; $offset <= 3; $offset++) {
                $rel = $createdProducts[($index + $offset) % $total];
                if ($rel->id !== $product->id) {
                    RelatedProduct::firstOrCreate([
                        'product_id' => $product->id,
                        'related_product_id' => $rel->id,
                    ]);
                }
            }
        }

        $this->command?->info('CelouraOnline demo categories (' . count($categories) . '), products (' . count($createdProducts) . '), collections, and related products seeded!');
    }

    private function copyTemplateProductImage(string $templateFile): ?string
    {
        $source = public_path('assets/gifoy/img/product/' . $templateFile);
        if (! File::exists($source)) {
            return null;
        }

        $targetName = 'celoura_' . $templateFile;
        $disk = Storage::disk('public');
        if (! $disk->exists('products/' . $targetName)) {
            $disk->put('products/' . $targetName, File::get($source));
        }

        return $targetName;
    }
}

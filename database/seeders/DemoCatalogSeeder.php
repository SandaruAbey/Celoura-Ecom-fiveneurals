<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::first();
        if (! $owner) {
            $owner = User::factory()->create([
                'name' => 'Vendra Admin',
                'email' => 'admin@vendra.local',
            ]);
        }

        $sourceDir = base_path('ad-assets/product image');
        $storageDirs = [
            'icons' => storage_path('app/public/icons'),
            'products' => storage_path('app/public/products'),
            'sub_images' => storage_path('app/public/products/sub-images'),
        ];

        foreach ($storageDirs as $dir) {
            File::ensureDirectoryExists($dir);
        }

        // Also mirror into public/storage if it is a regular folder (not a symlink).
        $mirrorPublic = is_dir(public_path('storage')) && ! is_link(public_path('storage'));
        if ($mirrorPublic) {
            File::ensureDirectoryExists(public_path('storage/icons'));
            File::ensureDirectoryExists(public_path('storage/products/sub-images'));
        }

        $copyAsset = function (string $filename, string $targetType) use ($sourceDir, $storageDirs, $mirrorPublic): ?string {
            $from = $sourceDir . DIRECTORY_SEPARATOR . $filename;
            if (! File::exists($from)) {
                return null;
            }

            $dest = $storageDirs[$targetType] . DIRECTORY_SEPARATOR . $filename;
            if (! File::exists($dest)) {
                File::copy($from, $dest);
            }

            if ($mirrorPublic) {
                $pubSub = match ($targetType) {
                    'icons' => 'storage/icons/' . $filename,
                    'sub_images' => 'storage/products/sub-images/' . $filename,
                    default => 'storage/products/' . $filename,
                };
                $pubDest = public_path($pubSub);
                if (! File::exists($pubDest)) {
                    File::copy($from, $pubDest);
                }
            }

            return $filename;
        };

        $categoryDefinitions = [
            [
                'name' => 'Fresh Vegetables',
                'slug' => 'fresh-vegetables',
                'description' => 'Farm-fresh organic vegetables harvested daily for your kitchen.',
                'icon' => 'cat-1.png',
            ],
            [
                'name' => 'Fresh Fruits',
                'slug' => 'fresh-fruits',
                'description' => 'Sweet, juicy seasonal fruits packed with natural vitamins.',
                'icon' => 'cat-2.png',
            ],
            [
                'name' => 'Snacks & Nuts',
                'slug' => 'snacks-and-nuts',
                'description' => 'Wholesome roasted nuts, chips, and crunchy everyday snacks.',
                'icon' => 'cat-3.png',
            ],
            [
                'name' => 'Coffee & Tea',
                'slug' => 'coffee-and-tea',
                'description' => 'Artisanal roasts, Ceylon teas, and comforting warm beverages.',
                'icon' => 'cat-4.png',
            ],
            [
                'name' => 'Dairy & Milk',
                'slug' => 'dairy-and-milk',
                'description' => 'Creamy Greek yogurts, organic cheeses, and fresh dairy essentials.',
                'icon' => 'cat-5.png',
            ],
            [
                'name' => 'Baking & Grains',
                'slug' => 'baking-and-grains',
                'description' => 'Organic quinoa, artisan flours, and whole-grain pantry staples.',
                'icon' => 'cat-9.png',
            ],
            [
                'name' => 'Organic Drinks',
                'slug' => 'organic-drinks',
                'description' => 'Refreshing sparkling drinks, cold-pressed juices, and tonics.',
                'icon' => 'cat-11.png',
            ],
            [
                'name' => 'Meat & Seafood',
                'slug' => 'meat-and-seafood',
                'description' => 'Responsibly sourced seafood fillets and high-protein meals.',
                'icon' => 'cat-12.png',
            ],
        ];

        $categories = [];
        foreach ($categoryDefinitions as $catData) {
            $iconFile = $copyAsset($catData['icon'], 'icons');
            $categories[$catData['slug']] = Category::updateOrCreate(
                ['slug' => $catData['slug']],
                [
                    'name' => $catData['name'],
                    'description' => $catData['description'],
                    'icon' => $iconFile,
                    'is_active' => true,
                    'created_by' => $owner->id,
                ]
            );
        }

        $productDefinitions = [
            [
                'name' => 'Seeds of Change Organic Quinoa & Brown Rice',
                'category' => 'baking-and-grains',
                'price' => 2450,
                'purchase_price' => 1750,
                'discount_price' => 1990,
                'deal_days' => 5,
                'qty' => 45,
                'image' => 'product-1-1.jpg',
                'sub_images' => ['product-1-2.jpg'],
                'description' => 'Certified organic quinoa and brown rice blend with a rich nutty flavor. Ready in minutes and ideal for wholesome bowls and family meals.',
            ],
            [
                'name' => 'All Natural Italian-Style Herb Bites',
                'category' => 'meat-and-seafood',
                'price' => 3200,
                'purchase_price' => 2400,
                'discount_price' => 2750,
                'deal_days' => 4,
                'qty' => 30,
                'image' => 'product-2-1.jpg',
                'sub_images' => ['product-2-2.jpg'],
                'description' => 'Seasoned with classic Italian herbs, garlic, and olive oil. Crafted with natural ingredients and zero artificial preservatives.',
            ],
            [
                'name' => 'Angie\'s Boomchickapop Sweet & Salty Kettle Corn',
                'category' => 'snacks-and-nuts',
                'price' => 1450,
                'purchase_price' => 980,
                'discount_price' => 1190,
                'deal_days' => 6,
                'qty' => 60,
                'image' => 'product-3-1.jpg',
                'sub_images' => ['product-3-2.jpg'],
                'description' => 'Whole-grain popped corn tossed with a balanced touch of cane sugar and sea salt. Gluten-free and light for guilt-free snacking.',
            ],
            [
                'name' => 'Crispy Classic Garden Veggie Crunch',
                'category' => 'fresh-vegetables',
                'price' => 1650,
                'purchase_price' => 1100,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 35,
                'image' => 'product-4-1.jpg',
                'sub_images' => ['product-4-2.jpg'],
                'description' => 'Crisp, farm-fresh garden vegetable medley lightly seasoned and packed to lock in natural crunch and nutrients.',
            ],
            [
                'name' => 'Blue Diamond Roasted Salted Almonds',
                'category' => 'snacks-and-nuts',
                'price' => 2890,
                'purchase_price' => 2100,
                'discount_price' => 2490,
                'deal_days' => 7,
                'qty' => 50,
                'image' => 'product-5-1.jpg',
                'sub_images' => ['product-5-2.jpg'],
                'description' => 'California-grown almonds slow-roasted and lightly dusted with sea salt. High in vitamin E and plant-based protein.',
            ],
            [
                'name' => 'Chobani Complete Vanilla Greek Yogurt',
                'category' => 'dairy-and-milk',
                'price' => 1850,
                'purchase_price' => 1300,
                'discount_price' => 1590,
                'deal_days' => null,
                'qty' => 28,
                'image' => 'product-6-1.jpg',
                'sub_images' => ['product-6-2.jpg'],
                'description' => 'Thick, creamy Madagascar vanilla Greek yogurt with 20g of protein per serving and live probiotic cultures.',
            ],
            [
                'name' => 'Canada Dry Craft Ginger Ale — 2L Bottle',
                'category' => 'organic-drinks',
                'price' => 980,
                'purchase_price' => 650,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 75,
                'image' => 'product-7-1.jpg',
                'sub_images' => ['product-7-2.jpg'],
                'description' => 'Crisp, refreshing ginger ale made with real ginger extract. Caffeine-free and perfect served chilled over ice.',
            ],
            [
                'name' => 'Encore Wild-Caught Alaskan Salmon Fillets',
                'category' => 'meat-and-seafood',
                'price' => 4800,
                'purchase_price' => 3600,
                'discount_price' => 4250,
                'deal_days' => null,
                'qty' => 18,
                'image' => 'product-8-1.jpg',
                'sub_images' => ['product-8-2.jpg'],
                'description' => 'Tender wild-caught Alaskan salmon portions rich in Omega-3 fatty acids. Ready to pan-sear, bake, or grill.',
            ],
            [
                'name' => 'Gorton\'s Crispy Golden Fish Fillets',
                'category' => 'meat-and-seafood',
                'price' => 3400,
                'purchase_price' => 2550,
                'discount_price' => 2950,
                'deal_days' => null,
                'qty' => 24,
                'image' => 'product-9-1.jpg',
                'sub_images' => ['product-9-2.jpg'],
                'description' => 'Flaky white fish fillets coated in a light, golden crispy batter. Quick to prepare for effortless weekday dinners.',
            ],
            [
                'name' => 'Artisan Caramel Swirl Cream Dessert',
                'category' => 'dairy-and-milk',
                'price' => 2150,
                'purchase_price' => 1500,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 22,
                'image' => 'product-10-1.jpg',
                'sub_images' => ['product-10-2.jpg'],
                'description' => 'Velvety sweet cream churned with ribbons of golden salted caramel and crisp waffle pieces.',
            ],
            [
                'name' => 'Organic Matcha Green Tea Powder — Ceremonial',
                'category' => 'coffee-and-tea',
                'price' => 3650,
                'purchase_price' => 2600,
                'discount_price' => 3150,
                'deal_days' => null,
                'qty' => 32,
                'image' => 'product-11-1.jpg',
                'sub_images' => ['product-11-2.jpg'],
                'description' => 'Stone-ground shade-grown ceremonial green tea packed with antioxidants. Smooth umami finish for lattes and traditional whisking.',
            ],
            [
                'name' => 'Fresh Orchard Honeycrisp Apples — 1kg Pack',
                'category' => 'fresh-fruits',
                'price' => 1750,
                'purchase_price' => 1200,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 40,
                'image' => 'product-12-1.jpg',
                'sub_images' => ['product-12-2.jpg'],
                'description' => 'Hand-picked Honeycrisp apples with a bright sweet-tart snap. Ideal for snacking, baking, and fresh salads.',
            ],
            [
                'name' => 'Cold-Pressed Tropical Citrus Juice Blend',
                'category' => 'organic-drinks',
                'price' => 1350,
                'purchase_price' => 900,
                'discount_price' => 1150,
                'deal_days' => null,
                'qty' => 48,
                'image' => 'product-13-1.jpg',
                'sub_images' => ['product-13-2.jpg'],
                'description' => '100% cold-pressed orange, passionfruit, and mango juice with no added sugar or concentrates.',
            ],
            [
                'name' => 'Ceylon Cinnamon & Vanilla Light Roast Coffee',
                'category' => 'coffee-and-tea',
                'price' => 2950,
                'purchase_price' => 2050,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 26,
                'image' => 'product-14-1.jpg',
                'sub_images' => ['product-14-2.jpg'],
                'description' => 'Single-origin Arabica beans infused with warm Ceylon cinnamon and natural Madagascar vanilla notes.',
            ],
            [
                'name' => 'Organic Heirloom Baby Spinach — 250g',
                'category' => 'fresh-vegetables',
                'price' => 890,
                'purchase_price' => 580,
                'discount_price' => null,
                'deal_days' => null,
                'qty' => 0,
                'is_stock_available' => false,
                'image' => 'product-15-1.jpg',
                'sub_images' => ['product-15-2.jpg'],
                'description' => 'Triple-washed tender baby spinach leaves grown without synthetic pesticides. Temporarily sold out—back soon.',
            ],
            [
                'name' => 'Vendra Organic Pantry Essentials Gift Box',
                'category' => 'baking-and-grains',
                'price' => 5400,
                'purchase_price' => 3900,
                'discount_price' => 4690,
                'deal_days' => null,
                'qty' => 15,
                'image' => 'product-16-1.jpg',
                'sub_images' => [
                    'product-16-2.jpg',
                    'product-16-3.jpg',
                    'product-16-4.jpg',
                    'product-16-5.jpg',
                    'product-16-6.jpg',
                    'product-16-7.jpg',
                ],
                'description' => 'A curated multi-pack of our bestselling organic pantry essentials, spices, and healthy snacks—perfect for gifting or restocking your kitchen.',
            ],
        ];

        foreach ($productDefinitions as $item) {
            $category = $categories[$item['category']];
            $mainImage = $copyAsset($item['image'], 'products');
            $inStock = $item['is_stock_available'] ?? ($item['qty'] > 0);

            $product = Product::updateOrCreate(
                ['name' => $item['name']],
                [
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'purchase_price' => $item['purchase_price'],
                    'discount_price' => $item['discount_price'],
                    'deal_ends_at' => $item['deal_days'] ? now()->addDays($item['deal_days']) : null,
                    'image' => $mainImage,
                    'is_active' => true,
                    'category_id' => $category->id,
                    'created_by' => $owner->id,
                    'is_stock_available' => $inStock,
                    'available_qty' => $item['qty'],
                    'is_sell_as_a_single_item' => false,
                    'has_variants' => false,
                ]
            );

            foreach ($item['sub_images'] as $subFile) {
                $copiedSub = $copyAsset($subFile, 'sub_images');
                if ($copiedSub) {
                    ProductImage::firstOrCreate([
                        'product_id' => $product->id,
                        'image_path' => $copiedSub,
                    ]);
                }
            }
        }

        $this->command?->info('DemoCatalogSeeder: Seeded ' . count($categories) . ' categories and ' . count($productDefinitions) . ' products with images.');
    }
}

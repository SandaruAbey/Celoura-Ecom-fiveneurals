<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CelouraCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $creatorId = User::orderBy('id')->value('id');

        if (! $creatorId) {
            $this->command?->error('No user found in the database. Create an admin user first before running CelouraCatalogSeeder.');

            return;
        }

        $categoriesData = [
            [
                'name' => 'Personal Care',
                'icon_class' => 'fa-solid fa-sparkles',
                'description' => 'Everyday beauty tools, skincare essentials, hair styling, and self-care favourites.',
            ],
            [
                'name' => 'Home Appliances',
                'icon_class' => 'fa-solid fa-house',
                'description' => 'Aesthetic lamps, organizers, mirrors, and cozy home essentials.',
            ],
            [
                'name' => 'Stationery Essentials',
                'icon_class' => 'fa-solid fa-pen-nib',
                'description' => 'Cute notebooks, sticky notes, pens, highlighters, and art sets.',
            ],
            [
                'name' => 'Kitchenware',
                'icon_class' => 'fa-solid fa-utensils',
                'description' => 'Mini blenders, cute mugs, glass cups, and practical dining sets.',
            ],
            [
                'name' => 'Mommy & Little Wonders',
                'icon_class' => 'fa-solid fa-baby',
                'description' => 'Thoughtful essentials for kids, babies, and moms on the go.',
            ],
            [
                'name' => 'Fashion',
                'icon_class' => 'fa-solid fa-bag-shopping',
                'description' => 'Stylish travel bags, lunch bags, raincoats, and everyday fashion accessories.',
            ],
            [
                'name' => 'Electronics',
                'icon_class' => 'fa-solid fa-headphones',
                'description' => 'Fun gadgets and portable electronics for daily enjoyment.',
            ],
            [
                'name' => 'Scent & Elegance',
                'icon_class' => 'fa-solid fa-spray-can-sparkles',
                'description' => 'Fragrant lotions, body washes, and nourishing hand creams.',
            ],
            [
                'name' => 'Glamour & Timepieces',
                'icon_class' => 'fa-solid fa-gem',
                'description' => 'Glamorous lip essentials, gift boxes, and signature beauty picks.',
            ],
            [
                'name' => 'Cuddle Corner',
                'icon_class' => 'fa-solid fa-heart',
                'description' => 'Soft plush teddies and huggable gifts for loved ones.',
            ],
        ];

        $categories = [];
        $categoriesAdded = 0;
        $categoriesSkipped = 0;

        foreach ($categoriesData as $cat) {
            $slug = Str::slug($cat['name']);
            $existing = Category::whereRaw('LOWER(name) = ?', [strtolower($cat['name'])])
                ->orWhere('slug', $slug)
                ->first();

            if ($existing) {
                $categories[$cat['name']] = $existing;
                $categoriesSkipped++;
                continue;
            }

            $categories[$cat['name']] = Category::create([
                'name' => $cat['name'],
                'slug' => $slug,
                'icon_class' => $cat['icon_class'],
                'description' => $cat['description'],
                'is_active' => true,
                'created_by' => $creatorId,
            ]);
            $categoriesAdded++;
        }

        // Uses Suggested Cute Product Name (Column C) only; Original Product Name is ignored.
        // Format: [category, name, cost (purchase_price), sale_price (discount_price), price]
        $productsData = [
            ['Personal Care', 'AquaDrop Bottle Dispenser Set – 5 pcs', 475.00, 675.00, 775.00],
            ['Personal Care', 'SilkySmooth Hair Remover', 195.00, 395.00, 495.00],
            ['Personal Care', 'GlowTouch 5-in-1 Beauty Massager', 435.00, 695.00, 795.00],
            ['Personal Care', 'Find Back (Confirm product name)', 695.00, 1095.00, 1195.00],
            ['Personal Care', 'SleekStyle Straightening Comb', 615.00, 995.00, 1095.00],
            ['Home Appliances', 'DreamGlow Crystal Ball Lamp', 495.00, 1195.00, 1295.00],
            ['Personal Care', 'BrowPerfect Eyebrow Trimmer', 750.00, 995.00, 1095.00],
            ['Home Appliances', 'GlamNest Jewellery Organizer', 590.00, 950.00, 1050.00],
            ['Home Appliances', 'PearlyGlow Night Light', 895.00, 1095.00, 1195.00],
            ['Home Appliances', 'PandaDream Night Light', 825.00, 1095.00, 1195.00],
            ['Personal Care', 'SkinGlow Derma Roller', 125.00, 425.00, 525.00],
            ['Home Appliances', 'ChooChoo Dream Table Lamp', 780.00, 995.00, 1095.00],
            ['Stationery Essentials', 'LittleArtist Mega Art Set', 875.00, 1450.00, 1550.00],
            ['Personal Care', 'GlamDoll Beauty Set', 750.00, 1050.00, 1150.00],
            ['Kitchenware', 'FreshSip Mini Juice Blender', 695.00, 995.00, 1095.00],
            ['Home Appliances', 'CozyWarm Mini Hot Water Bag', 275.00, 395.00, 495.00],
            ['Personal Care', 'AquaDrop Bottle Dispenser Set – 10 pcs', 495.00, 795.00, 895.00],
            ['Personal Care', 'Dry & Cozy Hair Towel', 195.00, 395.00, 495.00],
            ['Home Appliances', 'ShoeNest Organizer', 395.00, 595.00, 695.00],
            ['Kitchenware', 'PartyNest 10-Piece Plate Set', 265.00, 550.00, 650.00],
            ['Mommy & Little Wonders', 'LittleBites Kids Lunch Bag', 275.00, 525.00, 625.00],
            ['Fashion', 'ShoeBuddy Shoe Bag', 95.00, 150.00, 250.00],
            ['Fashion', 'WanderCharm Travel Bag', 985.00, 1495.00, 1595.00],
            ['Stationery Essentials', 'PaperNest Paper Organizer', 425.00, 695.00, 795.00],
            ['Mommy & Little Wonders', 'LittleCloud Baby Raincoat', 195.00, 295.00, 395.00],
            ['Personal Care', 'MiniGlam Hair Straightener', 295.00, 600.00, 700.00],
            ['Fashion', 'DailyBites Office Lunch Bag', 225.00, 550.00, 650.00],
            ['Personal Care', 'BunnyCurl Hair Styler', 695.00, 1095.00, 1195.00],
            ['Electronics', 'MiniStar Microphone', 795.00, 1250.00, 1350.00],
            ['Home Appliances', 'BeautyGlow Vanity Mirror', 995.00, 1595.00, 1695.00],
            ['Fashion', 'RainReady Reusable Raincoat', 250.00, 550.00, 650.00],
            ['Personal Care', 'LumiGlow LED Makeup Box', 2650.00, 3750.00, 3850.00],
            ['Personal Care', 'MagicGlow Beauty Mirror', 875.00, 1495.00, 1595.00],
            ['Home Appliances', 'FoldiNest Storage Box', 695.00, 995.00, 1095.00],
            ['Kitchenware', 'BunnySip Glass Cup', 295.00, 595.00, 695.00],
            ['Kitchenware', 'CozyMug 4-Piece Set', 398.75, 550.00, 650.00],
            ['Scent & Elegance', 'St. Ives SkinGlow Lotion', 1900.00, 2600.00, 2700.00],
            ['Personal Care', 'PrettyBrush Collection', 400.00, 500.00, 600.00],
            ['Personal Care', 'FlawlessBlend Beauty Sponge', 80.00, 150.00, 250.00],
            ['Personal Care', 'BrowArtist Brush', 50.00, 75.00, 175.00],
            ['Glamour & Timepieces', 'Kiss Beauty GlossyKiss Lip Gloss', 375.00, 650.00, 750.00],
            ['Personal Care', 'ClearSkin Whitehead Remover', 50.00, 95.00, 195.00],
            ['Personal Care', 'Any Lady Glam Eyeshadow Palette', 1150.00, 1650.00, 1750.00],
            ['Personal Care', 'Any Lady Fairy Glow Palette', 1100.00, 1450.00, 1550.00],
            ['Personal Care', 'Fit Me Flawless Powder', 550.00, 895.00, 995.00],
            ['Personal Care', 'Huda Beauty EyeGlam Liquid Liner', 150.00, 250.00, 350.00],
            ['Personal Care', 'Huda Beauty BrowPerfect Pencil', 90.00, 195.00, 295.00],
            ['Personal Care', 'HyperCurl Lash Mascara', 510.00, 1195.00, 1295.00],
            ['Personal Care', 'Lareen LashGlow Mascara', 490.00, 690.00, 790.00],
            ['Personal Care', 'Miss Rose LashGlam Mascara', 490.00, 690.00, 790.00],
            ['Personal Care', 'Kiss Beauty LashBloom Mascara', 490.00, 650.00, 750.00],
            ['Glamour & Timepieces', 'Huda Beauty Velvet Matte Lipstick', 370.00, 650.00, 750.00],
            ['Glamour & Timepieces', 'Huda Beauty LipPerfect Pencil', 120.00, 250.00, 350.00],
            ['Personal Care', 'BeautySoft Facial Band', 170.00, 220.00, 320.00],
            ['Glamour & Timepieces', 'Gulf Girl Glam Lipstick', 295.00, 595.00, 695.00],
            ['Personal Care', 'SweetKiss Lip Balm', 225.00, 490.00, 590.00],
            ['Scent & Elegance', 'Vaseline FreshGlow Body Wash', 1900.00, 2950.00, 3050.00],
            ['Personal Care', 'HydraGlow Hyaluronic Serum', 290.00, 490.00, 590.00],
            ['Personal Care', 'CollaGlow Skin Serum', 290.00, 490.00, 590.00],
            ['Cuddle Corner', 'BunnyHug Plush Teddy', 900.00, 1295.00, 1395.00],
            ['Glamour & Timepieces', 'Snitch Magic Gift Box', 975.00, 1275.00, 1375.00],
            ['Stationery Essentials', 'Note & Doodle Set', 110.00, 210.00, 310.00],
            ['Stationery Essentials', 'SweetHeart Sticky Notes', 90.00, 195.00, 295.00],
            ['Stationery Essentials', 'EraseMate Tin Set', 275.00, 360.00, 460.00],
            ['Stationery Essentials', 'Snitch Magic Notebook', 675.00, 875.00, 975.00],
            ['Stationery Essentials', 'Snow White Dream Notebook', 125.00, 250.00, 350.00],
            ['Stationery Essentials', 'DailyNote Notepad', 150.00, 325.00, 425.00],
            ['Stationery Essentials', 'Mini Snitch Notebook', 125.00, 210.00, 310.00],
            ['Stationery Essentials', 'Snitch Mini File', 125.00, 225.00, 325.00],
            ['Stationery Essentials', 'NoteTreasure Box Notebook', 175.00, 225.00, 325.00],
            ['Scent & Elegance', 'SoftTouch Hand Cream', 125.00, 195.00, 295.00],
            ['Personal Care', 'PrettyMirror Comb', 250.00, 350.00, 450.00],
            ['Personal Care', 'SmoothTouch Razors', 90.00, 225.00, 325.00],
            ['Personal Care', 'PocketGlow Mirrors', 110.00, 250.00, 350.00],
            ['Personal Care', 'GlamMirror Comb – Large', 125.00, 295.00, 395.00],
            ['Personal Care', 'PrettyGirl Mirror Comb', 125.00, 225.00, 325.00],
            ['Personal Care', 'SweetHeart Mirror Comb', 125.00, 225.00, 325.00],
            ['Personal Care', 'Frozen Princess Mirror Comb', 125.00, 225.00, 325.00],
            ['Stationery Essentials', 'MagicWrite Erasable Pen', 35.00, 120.00, 220.00],
            ['Stationery Essentials', 'BrightPop Highlighter Set', 300.00, 385.00, 485.00],
            ['Home Appliances', 'SoftTouch Facial Tissues', 23.00, 50.00, 150.00],
            ['Personal Care', 'FreshWipe Wet Tissues', 250.00, 325.00, 425.00],
        ];

        $productsAdded = 0;
        $productsSkipped = 0;

        foreach ($productsData as [$categoryName, $productName, $cost, $salePrice, $price]) {
            if (Product::whereRaw('LOWER(name) = ?', [strtolower($productName)])->exists()) {
                $productsSkipped++;
                continue;
            }

            $category = $categories[$categoryName] ?? null;
            if (! $category) {
                continue;
            }

            Product::create([
                'name' => $productName,
                'description' => null,
                'price' => $price,
                'purchase_price' => $cost,
                'discount_price' => ($salePrice > 0 && $salePrice < $price) ? $salePrice : null,
                'deal_ends_at' => null,
                'image' => null,
                'is_active' => true,
                'category_id' => $category->id,
                'created_by' => $creatorId,
                'is_stock_available' => true,
                'available_qty' => 10,
                'is_sell_as_a_single_item' => false,
                'has_variants' => false,
            ]);
            $productsAdded++;
        }

        $this->command?->info("CelouraCatalogSeeder complete: {$categoriesAdded} categories added ({$categoriesSkipped} already existed), {$productsAdded} products added ({$productsSkipped} already existed).");
    }
}

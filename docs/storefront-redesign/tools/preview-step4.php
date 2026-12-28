<?php
// Local sample data only: enough products to fill several shop pages, with a long name, an out of stock
// product and a higher price range. Never run this on a real database.
$root = getcwd();
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Category, Product, User};

if (Product::where('name', 'like', 'Sample Spice %')->exists()) {
    echo "sample data already present\n";
    exit(0);
}

$admin = User::where('email', 'admin@auth.com')->firstOrFail();
$categories = Category::orderBy('id')->get();
$categories->first()->update(['description' => 'Sample description for checking how category text sits in the page banner.']);

for ($i = 1; $i <= 44; $i++) {
    $category = $categories[$i % $categories->count()];
    Product::create([
        'name' => $i === 1 ? 'Sample Spice with a very long product name that needs to wrap over several lines' : "Sample Spice {$i}",
        'description' => 'Sample product for checking the shop pages',
        'price' => 40 + $i * 7.5,
        'discount_price' => $i % 3 === 0 ? 30 + $i * 6 : null,
        'is_active' => 1,
        'category_id' => $category->id,
        'created_by' => $admin->id,
        'is_stock_available' => $i % 11 !== 5,
        'available_qty' => $i % 11 === 5 ? 0 : 40,
        'is_sell_as_a_single_item' => 0,
    ]);
}

echo 'products ' . Product::count() . ', out of stock ' . Product::where('is_stock_available', false)->count() . "\n";

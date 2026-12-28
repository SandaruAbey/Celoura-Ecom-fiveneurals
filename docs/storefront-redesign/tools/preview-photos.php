<?php
// Local sample data only: gives the four Grade 1 sample products real photos, for demos. Never run this on a real database.
// The photos are from Pexels (see HANDOFF.md) and do not show the store's own products. Run from the project folder.
$root = getcwd();
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Storage;

$photos = [
    'Cinnamon Grade 1' => 'cinnamon',
    'Cardamom Grade 1' => 'cardamom',
    'Black Pepper Grade 1' => 'pepper',
    'Cloves Grade 1' => 'cloves',
];

foreach ($photos as $productName => $photo) {
    $product = Product::where('name', $productName)->first();
    if (! $product) {
        echo "not found: {$productName}\n";
        continue;
    }
    Storage::disk('public')->put("products/demo-{$photo}.jpg", file_get_contents(__DIR__ . "/sample-photos/{$photo}.jpg"));
    $product->update(['image' => "demo-{$photo}.jpg"]);
    // The old cartoon gallery images would show on the product page and when hovering over a card.
    ProductImage::where('product_id', $product->id)->delete();
    echo "{$productName}: demo-{$photo}.jpg\n";
}

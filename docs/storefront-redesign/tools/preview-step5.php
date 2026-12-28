<?php
// Local sample data only: gallery images, options, a long description, chosen related products and several reviews,
// so the product page has something to show. Never run this on a real database.
$root = getcwd();
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Category, Product, ProductImage, RelatedProduct, Review, User, Variation, VariationOption};
use Illuminate\Support\Facades\Storage;

if (Variation::where('name', 'Size / Weight')->exists()) {
    echo "sample data already present\n";
    exit(0);
}

$art = ['cinnamon', 'cardamom', 'pepper', 'spice-jar'];
foreach ($art as $name) {
    $svg = file_get_contents(public_path("assets/img/storefront/{$name}.svg"));
    Storage::disk('public')->put("products/sample-{$name}.svg", $svg);
    Storage::disk('public')->put("products/sub-images/sample-{$name}.svg", $svg);
}

$main = Product::where('name', 'Cinnamon Grade 1')->firstOrFail();
$main->update([
    'image' => 'sample-cinnamon.svg',
    'description' => "Sample description. Hand-rolled quills with a warm, sweet aroma, packed soon after harvest to keep their flavour. "
        . "This second sentence makes the text long enough to be shortened beside the price.\n\n"
        . "Keep in a cool, dry place away from direct sunlight. Reseal the pack after opening. This paragraph only appears in the full description tab.",
]);
foreach (['cardamom', 'pepper', 'spice-jar', 'cinnamon', 'cardamom'] as $name) {
    ProductImage::create(['product_id' => $main->id, 'image_path' => "sample-{$name}.svg"]);
}

$small = Product::where('name', 'Cardamom Grade 1')->firstOrFail();
$small->update(['image' => 'sample-cardamom.svg']);
foreach (['pepper', 'spice-jar'] as $name) {
    ProductImage::create(['product_id' => $small->id, 'image_path' => "sample-{$name}.svg"]);
}

foreach (Product::whereIn('name', ['Black Pepper Grade 1', 'Cloves Grade 1', 'Turmeric Grade 1'])->get() as $product) {
    $product->update(['image' => 'sample-pepper.svg']);
}

$size = Variation::create(['name' => 'Size / Weight', 'is_active' => true]);
foreach (['50g', '100g', '250g', '500g', '1kg'] as $name) {
    VariationOption::create(['name' => $name, 'variation_id' => $size->id]);
}
$grade = Variation::create(['name' => 'Grade', 'is_active' => true]);
foreach (['Alba', 'C5', 'C4'] as $name) {
    VariationOption::create(['name' => $name, 'variation_id' => $grade->id]);
}
Category::where('name', 'Cinnamon')->firstOrFail()->variations()->syncWithoutDetaching([$size->id, $grade->id]);

foreach (Product::whereIn('name', ['Cardamom Grade 1', 'Black Pepper Grade 1', 'Cloves Grade 1', 'Turmeric Grade 1'])->get() as $product) {
    RelatedProduct::create(['product_id' => $main->id, 'related_product_id' => $product->id]);
}

// Reviewers. The buyer account already bought Cardamom Grade 1 (preview-step3.php) without reviewing it, so it can use the form.
$texts = ['Lovely aroma and very fresh.', 'Good quality, arrived quickly and well packed.', 'Nice flavour, I would buy it again.', 'Decent, but the pack was smaller than I expected.', 'Excellent, the best I have tried so far.', 'Great value for the price.', 'Very good. Sample review to fill a second page of reviews.'];
foreach ($texts as $i => $text) {
    $user = User::create(['name' => "Sample Reviewer " . ($i + 1), 'email' => "reviewer{$i}@example.com", 'password' => bcrypt('Sup3r-Secret-Pass!'), 'email_verified_at' => now()]);
    $user->assignRole('user');
    Review::create(['user_id' => $user->id, 'product_id' => $main->id, 'rating' => [5, 4, 5, 3, 5, 4, 5][$i], 'comment' => $text, 'is_approved' => true]);
}

echo "product {$main->id} has " . $main->images()->count() . " extra images, " . $main->reviews()->count() . " reviews\n";

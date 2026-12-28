<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Variation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo data only: sells the sample products in sizes (and Cinnamon also in grades) with believable prices and stock.
 * Products that already have combinations are left alone, so it can be run again safely.
 *
 *   php artisan db:seed --class=SampleVariantsSeeder
 */
class SampleVariantsSeeder extends Seeder
{
    /** Blends stay as single packs, so the demo shows both kinds of product. */
    private const SIMPLE_CATEGORIES = ['Curry Blends'];

    /** Bigger packs cost less per gram. */
    private const SIZE_FACTORS = ['50g' => 1, '100g' => 1.85, '250g' => 4.3, '500g' => 8.2, '1kg' => 15.5];

    /** Lower grades cost less than the first one. */
    private const GRADE_FACTORS = [1, 0.85, 0.72];

    public function run(): void
    {
        $size = Variation::with('options')->where('name', 'like', '%Size%')->first();
        $grade = Variation::with('options')->where('name', 'like', '%Grade%')->first();

        if (! $size || $size->options->isEmpty()) {
            $this->command?->warn('No size variation with options, so nothing was added.');

            return;
        }

        DB::transaction(function () use ($size, $grade) {
            foreach (Category::with('products')->whereNotIn('name', self::SIMPLE_CATEGORIES)->get() as $category) {
                $category->variations()->syncWithoutDetaching([$size->id]);
                $useGrades = $grade && $category->variations()->whereKey($grade->id)->exists();

                foreach ($category->products as $index => $product) {
                    if ($product->variants()->exists()) {
                        continue;
                    }

                    $this->addVariants($product, $index, $size, $useGrades ? $grade : null);
                }
            }
        });
    }

    private function addVariants(Product $product, int $index, Variation $size, ?Variation $grade): void
    {
        // Cinnamon in grades skips 500g, so the table stays a readable size.
        $sizes = $size->options->filter(fn ($option) => isset(self::SIZE_FACTORS[$option->name]))
            ->reject(fn ($option) => $grade && $option->name === '500g')
            ->values();
        $grades = $grade ? $grade->options->take(2)->values() : collect([null]);
        $base = (float) $product->price;
        $saleShare = $product->discount_price && $product->discount_price < $product->price ? $product->discount_price / $product->price : null;
        $count = 0;

        foreach ($sizes as $sizeOption) {
            foreach ($grades as $gradeIndex => $gradeOption) {
                $price = $this->roundPrice($base * self::SIZE_FACTORS[$sizeOption->name] * self::GRADE_FACTORS[$gradeIndex]);
                $ids = array_filter([$sizeOption->id, $gradeOption?->id]);
                $count++;

                $variant = $product->variants()->create([
                    'option_key' => ProductVariant::keyFor($ids),
                    'price' => $price,
                    'discount_price' => $saleShare ? $this->roundPrice($price * $saleShare) : null,
                    // Mostly in stock, with the odd sold-out option so the page shows how that looks.
                    'stock' => ($index + $count) % 7 === 0 ? 0 : 6 + (($index * 7 + $count * 5) % 30),
                    'is_active' => true,
                    // Open on 100g, a more natural first choice than the smallest pack.
                    'is_default' => $sizeOption->name === '100g' && $gradeIndex === 0,
                ]);
                $variant->options()->sync($ids);
            }
        }

        $product->syncFromVariants();
    }

    private function roundPrice(float $price): float
    {
        return max(0.5, round($price * 2) / 2);
    }
}

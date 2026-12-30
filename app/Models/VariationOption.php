<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VariationOption extends Model
{
    protected $fillable = ['variation_id', 'name', 'color_code', 'position'];

    protected static function booted(): void
    {
        // A combination missing one of its options cannot be sold, so it goes too,
        // and each affected product's price and stock summary is worked out again.
        static::deleting(function (VariationOption $option) {
            $variants = ProductVariant::whereHas('options', fn ($query) => $query->whereKey($option->id))->get();
            $productIds = $variants->pluck('product_id')->unique();

            $variants->each->delete();

            Product::whereIn('id', $productIds)->get()->each->syncFromVariants(lostAllVariants: true);
        });
    }

    public function productVariants()
    {
        return $this->belongsToMany(ProductVariant::class, 'product_variant_options');
    }

    public function variation()
    {
        return $this->belongsTo(Variation::class);
    }
}

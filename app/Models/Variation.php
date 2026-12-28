<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * An option group, such as Size or Grade. Products in its categories can be sold in its options,
 * each combination with its own price and stock (see ProductVariant).
 */
class Variation extends Model
{
    protected $fillable = ['name', 'is_active', 'description'];

    protected $casts = ['is_active' => 'boolean'];

    public function options()
    {
        return $this->hasMany(VariationOption::class)->orderBy('position')->orderBy('id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'category_variations')->withTimestamps();
    }

    /**
     * Products sold in at least one of these options, with their category.
     *
     * @param  iterable<int>|null  $optionIds  only these options, or all of this group's options
     */
    public function productsUsing(?iterable $optionIds = null): Collection
    {
        $optionIds ??= $this->options()->pluck('id');

        return Product::whereHas('variants.options', fn ($query) => $query->whereIn('variation_options.id', collect($optionIds)->all()))
            ->orderBy('name')
            ->get(['id', 'name', 'category_id']);
    }

    /**
     * How many products each option is sold in, keyed by option id.
     */
    public function productCountsByOption(): Collection
    {
        return ProductVariant::query()
            ->join('product_variant_options', 'product_variant_options.product_variant_id', '=', 'product_variants.id')
            ->join('variation_options', 'variation_options.id', '=', 'product_variant_options.variation_option_id')
            ->where('variation_options.variation_id', $this->id)
            ->groupBy('variation_options.id')
            ->selectRaw('variation_options.id as option_id, COUNT(DISTINCT product_variants.product_id) as products')
            ->pluck('products', 'option_id');
    }
}

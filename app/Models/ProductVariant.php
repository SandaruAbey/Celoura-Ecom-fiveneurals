<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One combination of options a product is sold in, such as "250g, Alba", with its own price and stock.
 */
class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'option_key',
        'image',
        'price',
        'purchase_price',
        'discount_price',
        'stock',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'purchase_price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'stock' => 'integer',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    /**
     * The same combination always gives the same key, whatever order the options were chosen in.
     */
    public static function keyFor(iterable $optionIds): string
    {
        return collect($optionIds)->map(fn ($id) => (int) $id)->filter()->unique()->sort()->implode('-');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function options()
    {
        return $this->belongsToMany(VariationOption::class, 'product_variant_options')
            ->with('variation')
            ->orderBy('variation_options.variation_id')
            ->orderBy('variation_options.position');
    }

    public function hasSale(): bool
    {
        return $this->discount_price !== null && (float) $this->discount_price > 0 && (float) $this->discount_price < (float) $this->price;
    }

    public function sellingPrice(): float
    {
        return (float) ($this->hasSale() ? $this->discount_price : $this->price);
    }

    public function canBeBought(): bool
    {
        return $this->is_active && $this->stock > 0;
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset('storage/products/variants/' . $this->image) : null;
    }

    /**
     * Such as "250g · Alba", in the order the options are set up.
     */
    public function label(): string
    {
        return $this->options->pluck('name')->implode(' · ');
    }

    /**
     * The chosen options in the shape carts and orders already store.
     */
    public function chosenOptions(): array
    {
        return $this->options->map(fn (VariationOption $option) => [
            'variation_id' => $option->variation_id,
            'variation_name' => $option->variation?->name,
            'option_id' => $option->id,
            'name' => $option->name,
        ])->values()->all();
    }
}

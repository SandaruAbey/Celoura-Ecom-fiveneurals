<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /**
     * At or below this quantity, the admin dashboard lists a product as low stock.
     */
    public const LOW_STOCK_LIMIT = 10;

    protected $fillable = [
        'name',
        'description',
        'price',
        'purchase_price',
        'discount_price',
        'deal_ends_at',
        'image',
        'is_active',
        'category_id',
        'created_by',
        'is_stock_available',
        'available_qty',
        'is_sell_as_a_single_item',
        'has_variants',
    ];

    protected $casts = [
        'deal_ends_at' => 'datetime',
        'has_variants' => 'boolean',
    ];

    /**
     * Products on sale right now with an end date still in the future.
     */
    public function scopeActiveDeal($query)
    {
        return $query->where('deal_ends_at', '>', now())
            ->whereNotNull('discount_price')
            ->whereColumn('discount_price', '<', 'price')
            ->where('is_stock_available', true);
    }

    /**
     * What customers can see: the product and its category are both switched on.
     */
    public function scopeOnStore($query)
    {
        return $query->where('is_active', true)
            ->whereHas('category', fn ($category) => $category->where('is_active', true));
    }

    public function isOnStore(): bool
    {
        return (bool) $this->is_active && (bool) $this->category?->is_active;
    }

    /**
     * Admins can change any product. Other staff can change the ones they added.
     */
    public function canBeManagedBy(User $user): bool
    {
        return $user->hasRole('admin') || $this->created_by === $user->id;
    }

    public function scopeOutOfStock($query)
    {
        return $query->where('is_active', true)->stockLevel('out');
    }

    public function scopeLowStock($query)
    {
        return $query->where('is_active', true)->stockLevel('low');
    }

    /**
     * in, low (some left, at or under the limit) or out. Stock is stored as text, so it is read as a number here.
     */
    public function scopeStockLevel($query, string $level)
    {
        $quantity = 'CAST(available_qty AS DECIMAL(10,0))';

        return match ($level) {
            'out' => $query->where(fn ($query) => $query->where('is_stock_available', false)->orWhereRaw("{$quantity} <= 0")),
            'low' => $query->where('is_stock_available', true)->whereRaw("{$quantity} BETWEEN 1 AND ?", [self::LOW_STOCK_LIMIT]),
            default => $query->where('is_stock_available', true)->whereRaw("{$quantity} > 0"),
        };
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Whether an "Add" button can add straight away. Products with options are chosen
     * on the product page, and staff accounts cannot use the cart.
     */
    public function canAddDirectly(): bool
    {
        $mustChooseOptions = $this->has_variants;
        $isStaff = auth()->check() && ! auth()->user()->hasRole('user');

        return ! $mustChooseOptions && ! $isStaff;
    }

    /**
     * The price a customer pays right now.
     */
    public function sellingPrice(): float
    {
        return (float) ($this->discount_price && $this->price > $this->discount_price ? $this->discount_price : $this->price);
    }

    /**
     * The combinations this product is sold in, each with its own price and stock. Empty for a simple product.
     */
    public function variants()
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    /**
     * For a product sold in combinations, its own price and stock become a summary of them:
     * the cheapest combination a customer can buy, and the stock of all of them together.
     * Listings, filters, deals and the dashboard then work the same for every product.
     */
    public function syncFromVariants(bool $lostAllVariants = false): void
    {
        $variants = $this->variants()->get();

        if ($variants->isEmpty()) {
            if ($this->has_variants) {
                // Turned into a simple product in the form, which also set its own stock. When the last
                // combinations disappeared another way, nothing is known to be in stock until staff say so.
                $this->forceFill(['has_variants' => false] + ($lostAllVariants ? ['available_qty' => 0, 'is_stock_available' => false] : []))->save();
            }

            return;
        }

        $active = $variants->where('is_active', true);
        $buyable = $active->filter->canBeBought();
        $cheapest = ($buyable->isNotEmpty() ? $buyable : ($active->isNotEmpty() ? $active : $variants))
            ->sortBy(fn (ProductVariant $variant) => $variant->sellingPrice())
            ->first();
        $stock = (int) $active->sum('stock');

        $this->forceFill([
            'has_variants' => true,
            'price' => $cheapest->price,
            'purchase_price' => $cheapest->purchase_price !== null ? $cheapest->purchase_price : $this->purchase_price,
            'discount_price' => $cheapest->hasSale() ? $cheapest->discount_price : null,
            'available_qty' => $stock,
            'is_stock_available' => $stock > 0,
        ])->save();
    }

    /**
     * Takes sold items off the stock of the combination, or of the product when it has none.
     * Stock never goes below 0.
     */
    public static function reduceStock(?int $productId, ?int $variantId, int $quantity): void
    {
        $product = $productId ? static::find($productId) : null;

        if (! $product) {
            return;
        }

        $variant = $variantId ? $product->variants()->whereKey($variantId)->first() : null;

        if ($variant) {
            if ($variant->stock < $quantity) {
                \Log::warning("Variant {$variant->id} of product {$product->id} had {$variant->stock} in stock for an order of {$quantity}.");
            }
            $variant->update(['stock' => max(0, $variant->stock - $quantity)]);
            $product->syncFromVariants();

            return;
        }

        $left = (int) $product->available_qty - $quantity;
        if ($left < 0) {
            \Log::warning("Product {$product->id} had {$product->available_qty} in stock for an order of {$quantity}.");
        }
        $product->available_qty = max(0, $left);
        $product->is_stock_available = $left > 0;
        $product->save();
    }

    /**
     * Puts items back, for a cancelled order. The combination's stock when there is one, otherwise the product's.
     */
    public static function returnStock(?int $productId, ?int $variantId, int $quantity): void
    {
        $product = $productId ? static::find($productId) : null;

        if (! $product) {
            return;
        }

        $variant = $variantId ? $product->variants()->whereKey($variantId)->first() : null;

        if ($variant) {
            $variant->increment('stock', $quantity);
            $product->syncFromVariants();

            return;
        }

        $product->available_qty = (int) $product->available_qty + $quantity;
        $product->is_stock_available = $product->available_qty > 0;
        $product->save();
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->whereNull('parent_id')->approved()->latest();
    }

    public function allReviews()
    {
        return $this->hasMany(Review::class)->whereNull('parent_id')->latest();
    }

    public function getAverageRatingAttribute()
    {
        return $this->reviews()->avg('rating') ?? 0;
    }

    public function getTotalReviewsAttribute()
    {
        return $this->reviews()->count();
    }

    public function getRatingDistributionAttribute()
    {
        $distribution = [];
        for ($i = 1; $i <= 5; $i++) {
            $distribution[$i] = $this->reviews()->where('rating', $i)->count();
        }
        return $distribution;
    }

    public function relatedProducts()
    {
        return $this->hasMany(RelatedProduct::class, 'product_id');
    }
}

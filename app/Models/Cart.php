<?php

namespace App\Models;

use App\Support\GuestCart;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Facades\Auth;

class Cart extends Model
{
    use Prunable;

    protected $fillable = [
        'user_id',
        'guest_token',
        'product_id',
        'product_variant_id',
        'quantity',
        'price',
        'total',
        'variation',
        'status'
    ];

    protected $casts = [
        'reminder_sent_at' => 'datetime',
    ];

    /**
     * The cart of whoever is making this request: their account, or the visitor's cookie.
     */
    public function scopeCurrent($query)
    {
        if (Auth::check()) {
            return $query->where('user_id', Auth::id());
        }

        $token = GuestCart::token();

        return $token ? $query->where('guest_token', $token) : $query->whereRaw('1 = 0');
    }

    /**
     * Abandoned guest carts are removed by the scheduled model:prune command.
     */
    public function prunable()
    {
        return static::whereNotNull('guest_token')
            ->where('updated_at', '<', now()->subDays(GuestCart::LIFETIME_DAYS));
    }

    /**
     * Skips Eloquent's update so updated_at keeps meaning "when the customer last changed this".
     */
    public static function markReminded(array $ids): void
    {
        static::whereKey($ids)->toBase()->update(['reminder_sent_at' => now()]);
    }

    /**
     * Compares chosen options, treating "no options" the same however it was stored.
     */
    public static function optionsKey(?string $variation): string
    {
        return collect(json_decode($variation ?: '[]', true) ?: [])
            ->pluck('option_id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->implode(',');
    }

    public function chosenOptions(): array
    {
        return json_decode($this->variation ?: '[]', true) ?: [];
    }

    /**
     * Today's price for one: the chosen combination's, or the product's when it has none.
     */
    public function unitPrice(): float
    {
        return $this->variant ? $this->variant->sellingPrice() : $this->product->sellingPrice();
    }

    /**
     * How many can still be bought of exactly what this line holds.
     */
    public function stockLeft(): int
    {
        if ($this->product_variant_id) {
            return $this->variant?->is_active ? (int) $this->variant->stock : 0;
        }

        // A line from before this product had combinations no longer says which one the customer wants.
        if ($this->product->has_variants) {
            return 0;
        }

        return $this->product->is_stock_available ? (int) $this->product->available_qty : 0;
    }

    /**
     * Why this line cannot be bought right now, or null when it can.
     */
    public function problem(): ?string
    {
        $left = $this->stockLeft();

        if (! $this->product->isOnStore() || $left < 1) {
            return 'No longer available';
        }

        return $this->quantity > $left
            ? 'Only ' . $left . ' left in stock'
            : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}

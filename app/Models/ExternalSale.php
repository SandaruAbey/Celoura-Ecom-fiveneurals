<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalSale extends Model
{
    protected $fillable = [
        'sales_platform_id',
        'product_id',
        'product_variant_id',
        'variant_label',
        'quantity',
        'unit_price',
        'unit_cost',
        'total_amount',
        'sold_at',
        'external_order_ref',
        'notes',
        'stock_deducted',
        'created_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'sold_at' => 'date',
        'stock_deducted' => 'boolean',
    ];

    public function platform(): BelongsTo
    {
        return $this->belongsTo(SalesPlatform::class, 'sales_platform_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

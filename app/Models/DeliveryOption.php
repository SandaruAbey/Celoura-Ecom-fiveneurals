<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryOption extends Model
{
    protected $fillable = [
        'delivery_zone_id',
        'name',
        'price',
        'free_over',
        'is_active',
    ];

    public function zone()
    {
        return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id');
    }

    /**
     * The fee for an order of this size, in the base currency: free once the order reaches free_over.
     */
    public function feeFor(float $baseSubtotal): float
    {
        return $this->free_over !== null && $baseSubtotal >= (float) $this->free_over ? 0.0 : (float) $this->price;
    }
}

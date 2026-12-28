<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerInfo extends Model
{
    protected $fillable = [
        'first_name',
        'last_name',
        'user_id',
        'phone',
        'address',
        'city',
        'state',
        'zip',
        'country',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected $casts = [
        'is_order_copy' => 'boolean',
    ];

    /**
     * A frozen copy for an order, so later changes to the saved address cannot change the order.
     */
    public function copyForOrder(): self
    {
        $copy = $this->replicate();
        $copy->is_order_copy = true;
        $copy->save();

        return $copy;
    }

    public function countryName(): string
    {
        return config('shop.countries')[$this->country] ?? (string) $this->country;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductListItem extends Model
{
    protected $fillable = ['product_lists_id', 'product_id', 'position'];

    public function productList()
    {
        return $this->belongsTo(ProductList::class, 'product_lists_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A collection: a hand-picked set of products shown as its own row on the home page.
 * Called "Collections" in the admin. The table keeps its old name.
 */
class ProductList extends Model
{
    /** How many collections and products per collection the home page shows. */
    public const HOME_LIMIT = 3;

    public const HOME_PRODUCTS = 10;

    protected $fillable = ['name', 'description', 'is_active', 'position', 'created_by'];

    protected $casts = ['is_active' => 'boolean'];

    public function productListItems()
    {
        return $this->hasMany(ProductListItem::class, 'product_lists_id');
    }

    /**
     * The products in the order set by the owner.
     */
    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_list_items', 'product_lists_id', 'product_id')
            ->withPivot('position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Admins can change any collection. Other staff can change the ones they added.
     */
    public function canBeManagedBy(User $user): bool
    {
        return $user->hasRole('admin') || (int) $this->created_by === (int) $user->id;
    }

    /**
     * The collections the home page shows: switched on, in the order set.
     */
    public function scopeForHome($query)
    {
        return $query->where('is_active', true)->orderBy('position')->orderBy('id');
    }
}

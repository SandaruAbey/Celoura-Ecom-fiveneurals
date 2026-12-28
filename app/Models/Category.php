<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'icon_class',
        'is_active',
        'created_by',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Admins can change any category. Other staff can change the ones they added.
     */
    public function canBeManagedBy(User $user): bool
    {
        return $user->hasRole('admin') || $this->created_by === $user->id;
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function variations()
    {
        return $this->belongsToMany(Variation::class, 'category_variations');
    }
}

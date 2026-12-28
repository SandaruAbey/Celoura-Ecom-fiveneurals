<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;
use Auth;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;
    use HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'profile_picture',
        'email_verified_at',
        'is_blocked',
        'google_id',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'invited_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_blocked' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the customer info associated with the user.
     */
    public function customerInfo()
    {
        return $this->hasOne(CustomerInfo::class)->where('is_order_copy', false);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function filteredOrders()
    {
        return $this->hasMany(Order::class)->placed();
    }

    public function cart()
    {
        return $this->hasMany(Cart::class)->where('status', 'pending');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function hasReviewedProduct($productId)
    {
        return $this->reviews()->whereNull('parent_id')->where('product_id', $productId)->exists();
    }

    public function getProductReview($productId)
    {
        return $this->reviews()->whereNull('parent_id')->where('product_id', $productId)->first();
    }


}

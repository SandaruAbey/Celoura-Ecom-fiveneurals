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
        'must_change_password',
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
            'must_change_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Public URL for the user's uploaded profile picture (or OAuth avatar), or null if none exists.
     */
    public function avatarUrl(): ?string
    {
        if ($this->profile_picture) {
            $name = basename((string) $this->profile_picture);
            // Ignore legacy stock cartoon placeholders (avt1.png, avt2.png...) so initial-letter avatars show until a real photo is uploaded.
            if (! preg_match('/^avt\d+\.png$/i', $name)) {
                $path = public_path('assets/img/avatars/' . $name);
                if (is_file($path)) {
                    return asset('assets/img/avatars/' . $name) . '?v=' . filemtime($path);
                }
            }
        }

        if ($this->avatar && str_starts_with((string) $this->avatar, 'http')) {
            return $this->avatar;
        }

        return null;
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

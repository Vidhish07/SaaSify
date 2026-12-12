<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'status',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function restaurantsOwned(): HasMany
    {
        return $this->hasMany(Restaurant::class, 'owner_id');
    }

    public function staffMemberships(): HasMany
    {
        return $this->hasMany(RestaurantStaff::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function deliveryPartner(): HasOne
    {
        return $this->hasOne(DeliveryPartner::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function isPlatformAdmin(): bool
    {
        return $this->role === UserRole::PlatformAdmin;
    }

    public function isRestaurantOperator(): bool
    {
        return in_array($this->role, [UserRole::RestaurantOwner, UserRole::RestaurantStaff], true)
            || $this->restaurantsOwned()->exists()
            || $this->staffMemberships()->where('status', 'active')->exists();
    }

    public function isDeliveryPartner(): bool
    {
        return $this->role === UserRole::DeliveryPartner;
    }

    public function canShop(): bool
    {
        return $this->role !== UserRole::PlatformAdmin;
    }
}
<?php

namespace App\Models;

use App\Enums\RestaurantStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Restaurant extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'description',
        'phone',
        'email',
        'cuisine',
        'status',
        'rejection_reason',
        'accepts_cod',
    ];

    protected function casts(): array
    {
        return [
            'status' => RestaurantStatus::class,
            'accepts_cod' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(RestaurantBranch::class);
    }

    public function hours(): HasManyThrough
    {
        return $this->hasManyThrough(RestaurantHour::class, RestaurantBranch::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(MenuCategory::class);
    }

    public function menuCategories(): HasMany
    {
        return $this->categories();
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(RestaurantStaff::class);
    }
}
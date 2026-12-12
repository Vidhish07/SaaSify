<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'restaurant_id',
        'name',
        'description',
        'price_paise',
        'image_path',
        'is_veg',
        'is_active',
        'prep_minutes',
    ];

    protected function casts(): array
    {
        return [
            'price_paise' => 'integer',
            'is_veg' => 'boolean',
            'is_active' => 'boolean',
            'prep_minutes' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
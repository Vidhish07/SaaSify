<?php

namespace App\Services;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MenuService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(Restaurant $restaurant, array $data): MenuCategory
    {
        return $restaurant->menuCategories()->create([
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(MenuCategory $category, array $data): MenuCategory
    {
        $category->update(array_intersect_key($data, array_flip([
            'name',
            'sort_order',
            'is_active',
        ])));

        return $category->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createItem(MenuCategory $category, array $data): MenuItem
    {
        $item = MenuItem::query()->create([
            'category_id' => $category->id,
            'restaurant_id' => $category->restaurant_id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price_paise' => (int) $data['price_paise'],
            'is_veg' => $data['is_veg'] ?? true,
            'is_active' => $data['is_active'] ?? true,
            'prep_minutes' => $data['prep_minutes'] ?? null,
        ]);

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $item->update([
                'image_path' => $this->storeImage($category->restaurant_id, $data['image']),
            ]);
        }

        return $item->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateItem(MenuItem $item, array $data): MenuItem
    {
        $item->update(array_intersect_key($data, array_flip([
            'name',
            'description',
            'price_paise',
            'is_veg',
            'is_active',
            'prep_minutes',
        ])));

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            if ($item->image_path) {
                Storage::disk('local')->delete($item->image_path);
            }

            $item->update([
                'image_path' => $this->storeImage($item->restaurant_id, $data['image']),
            ]);
        }

        return $item->fresh();
    }

    public function setAvailability(MenuItem $item, bool $available): MenuItem
    {
        $item->update(['is_active' => $available]);

        return $item->fresh();
    }

    private function storeImage(int $restaurantId, UploadedFile $image): string
    {
        $directory = "restaurants/{$restaurantId}/menu";

        return $image->store($directory, 'local');
    }
}
